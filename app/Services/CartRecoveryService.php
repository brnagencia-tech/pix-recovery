<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartRecoveryJob;
use App\Models\Client;
use App\Models\PixPayment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CartRecoveryService
{
    private const STEP_OFFSETS = [
        CartRecoveryJob::STEP_AFTER_1H => 60,
        CartRecoveryJob::STEP_AFTER_2H => 120,
        CartRecoveryJob::STEP_AFTER_24H => 1_440,
        CartRecoveryJob::STEP_AFTER_48H => 2_880,
    ];

    public function handleCartCreated(array $payload): Cart
    {
        return DB::transaction(function () use ($payload) {
            /** @var Client $client */
            $client = Client::query()->active()->findOrFail($payload['client_id']);

            $cart = Cart::query()->updateOrCreate(
                ['provider_charge_id' => $payload['provider_charge_id']],
                [
                    'client_id' => $client->id,
                    'customer_name' => $payload['customer_name'],
                    'customer_phone' => $payload['customer_phone'],
                    'items' => $this->normalizeItems($payload['items']),
                    'total' => (float) $payload['total'],
                    'status' => 'pending',
                    'pix_key' => $payload['pix_key'] ?? null,
                    'expires_at' => isset($payload['expires_at']) ? Carbon::parse($payload['expires_at']) : Carbon::now()->addDay(),
                ]
            );

            $this->syncJobsForCart($cart->fresh(['client', 'recoveryJobs']));

            return $cart->load('recoveryJobs');
        });
    }

    public function handlePixNotification(array $payload): array
    {
        return DB::transaction(function () use ($payload) {
            $cart = $this->findCartFromPixPayload($payload);

            if (! $cart) {
                return ['status' => 'ignored'];
            }

            $payment = PixPayment::query()->updateOrCreate([
                'cart_id' => $cart->id,
                'provider' => $payload['provider'],
            ], [
                'provider_charge_id' => $payload['provider_charge_id'],
                'status' => $payload['status'],
                'payload' => $payload['payload'] ?? null,
                'received_at' => Carbon::now(),
            ]);

            $normalized = $this->normalizePixStatus($payload['status']);

            $cartUpdates = [];

            if ($normalized === 'paid') {
                $cartUpdates['status'] = 'paid';
                $cartUpdates['paid_at'] = Carbon::now();
                $this->markJobsDone($cart);
            } elseif ($normalized === 'abandoned') {
                $cartUpdates['status'] = 'abandoned';
                $cartUpdates['abandoned_at'] = Carbon::now();
                $this->cancelJobs($cart, CartRecoveryJob::STEP_CANCELLED);
            } elseif ($normalized === 'cancelled') {
                $cartUpdates['status'] = 'cancelled';
                $cartUpdates['cancelled_at'] = Carbon::now();
                $this->cancelJobs($cart, CartRecoveryJob::STEP_CANCELLED);
            }

            if ($cartUpdates) {
                $cart->fill($cartUpdates)->save();
            }

            return [
                'cart_id' => $cart->id,
                'cart_status' => $cartUpdates['status'] ?? $cart->status,
                'payment_id' => $payment->id,
                'normalized_status' => $normalized,
            ];
        });
    }

    public function syncJobsForCart(Cart $cart): void
    {
        $client = $cart->client ?? $cart->client()->first();

        $steps = $this->resolveFunnelSteps($client);
        $now = Carbon::now();

        foreach ($steps as $step => $definition) {
            $scheduledAt = $cart->created_at->copy()->addMinutes($definition['offset_minutes']);

            if ($scheduledAt->lessThan($now)) {
                $scheduledAt = $now;
            }

            CartRecoveryJob::query()->updateOrCreate(
                [
                    'cart_id' => $cart->id,
                    'client_id' => $client->id,
                    'step' => $step,
                ],
                [
                    'status' => $client->paused_at ? CartRecoveryJob::STATUS_PAUSED : CartRecoveryJob::STATUS_PENDING,
                    'scheduled_at' => $scheduledAt,
                    'metadata' => [
                        'template' => $definition['template'],
                        'text' => $definition['text'] ?? null,
                        'offset_minutes' => $definition['offset_minutes'],
                    ],
                ]
            );
        }

        $stepsToKeep = array_keys($steps);

        CartRecoveryJob::query()
            ->where('cart_id', $cart->id)
            ->when($stepsToKeep !== [], function ($query) use ($stepsToKeep) {
                $query->whereNotIn('step', $stepsToKeep);
            })
            ->whereNotIn('step', [CartRecoveryJob::STEP_DONE, CartRecoveryJob::STEP_CANCELLED])
            ->update([
                'step' => CartRecoveryJob::STEP_CANCELLED,
                'status' => CartRecoveryJob::STATUS_SKIPPED,
                'finished_at' => Carbon::now(),
            ]);
    }

    public function markJobsDone(Cart $cart): void
    {
        CartRecoveryJob::query()
            ->where('cart_id', $cart->id)
            ->whereNotIn('step', [CartRecoveryJob::STEP_DONE, CartRecoveryJob::STEP_CANCELLED])
            ->update([
                'step' => CartRecoveryJob::STEP_DONE,
                'status' => CartRecoveryJob::STATUS_SKIPPED,
                'finished_at' => Carbon::now(),
            ]);
    }

    public function cancelJobs(Cart $cart, string $step = CartRecoveryJob::STEP_CANCELLED): void
    {
        CartRecoveryJob::query()
            ->where('cart_id', $cart->id)
            ->whereNotIn('step', [CartRecoveryJob::STEP_DONE, CartRecoveryJob::STEP_CANCELLED])
            ->update([
                'step' => $step,
                'status' => CartRecoveryJob::STATUS_SKIPPED,
                'finished_at' => Carbon::now(),
            ]);
    }

    public function buildResumeLink(Cart $cart, Client $client, ?string $step = null): string
    {
        $base = data_get($client->config_json, 'utm_base', config('app.frontend_url', config('app.url')));
        $stepSlug = $step ?: 'initial';

        $query = http_build_query([
            'cart' => $cart->id,
            'utm_source' => 'whatsapp',
            'utm_medium' => 'recovery',
            'utm_campaign' => 'cart_' . $stepSlug,
        ]);

        return rtrim($base, '/') . '?' . $query;
    }

    private function normalizeItems(array $items): array
    {
        return collect($items)->map(function ($item) {
            $qty = max(1, (int) ($item['qty'] ?? 1));
            $price = round((float) ($item['price'] ?? 0), 2);

            return [
                'name' => (string) ($item['name'] ?? 'Item'),
                'qty' => $qty,
                'price' => $price,
                'total' => round($qty * $price, 2),
            ];
        })->values()->all();
    }

    private function resolveFunnelSteps(Client $client): array
    {
        $config = $client->config_json['funnel'] ?? [];

        $steps = [];

        foreach (self::STEP_OFFSETS as $step => $minutes) {
            $stepConfig = $config[$step] ?? ['enabled' => true];

            if (data_get($stepConfig, 'enabled', true)) {
                $steps[$step] = [
                    'offset_minutes' => $minutes,
                    'template' => data_get($stepConfig, 'template', 'cart_reminder_template_v1'),
                    'text' => data_get($stepConfig, 'text'),
                ];
            }
        }

        return $steps;
    }

    private function findCartFromPixPayload(array $payload): ?Cart
    {
        if (! empty($payload['cart_id'])) {
            return Cart::query()->with('client')->find($payload['cart_id']);
        }

        if (! empty($payload['provider_charge_id'])) {
            return Cart::query()->with('client')->where('provider_charge_id', $payload['provider_charge_id'])->first();
        }

        return null;
    }

    private function normalizePixStatus(string $status): string
    {
        $status = strtolower($status);

        return match (true) {
            str_contains($status, 'paid'),
            str_contains($status, 'confirm'),
            str_contains($status, 'settled') => 'paid',
            str_contains($status, 'expire'),
            str_contains($status, 'abandon') => 'abandoned',
            str_contains($status, 'cancel') => 'cancelled',
            default => 'pending',
        };
    }
}
