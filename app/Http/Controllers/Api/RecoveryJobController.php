<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\RecoveryJobUpdateRequest;
use App\Models\CartRecoveryJob;
use App\Services\CartRecoveryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

class RecoveryJobController extends Controller
{
    public function __construct(private readonly CartRecoveryService $recoveryService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'due' => ['nullable', 'boolean'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $user = $request->user();

        $query = CartRecoveryJob::query()
            ->with(['cart', 'client']);

        if ($user->role !== UserRole::MASTER) {
            $query->where('client_id', $user->client_id);
        } elseif (! empty($validated['client_id'])) {
            $query->where('client_id', $validated['client_id']);
        }

        if ($request->boolean('due')) {
            $query->due();
        }

        $jobs = $query
            ->orderBy('scheduled_at')
            ->limit($validated['limit'] ?? 50)
            ->get();

        return response()->json([
            'data' => $jobs->map(fn ($job) => $this->transformJob($job))->all(),
        ]);
    }

    public function update(RecoveryJobUpdateRequest $request, CartRecoveryJob $job): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== UserRole::MASTER && $job->client_id !== $user->client_id) {
            abort(403, 'Você não tem permissão para atualizar este job.');
        }

        $data = $request->validated();

        if ($user->role === UserRole::STAFF) {
            $data = Arr::only($data, ['status', 'acknowledged_at', 'finished_at', 'metadata']);
        }

        if (($data['status'] ?? null) === CartRecoveryJob::STATUS_SENT && empty($data['sent_at'])) {
            $data['sent_at'] = Carbon::now();
        }

        $job->fill($data);
        $job->save();

        return response()->json([
            'job' => $this->transformJob($job->fresh(['cart', 'client'])),
        ]);
    }

    private function transformJob(CartRecoveryJob $job): array
    {
        $client = $job->client;
        $cart = $job->cart;

        return [
            'id' => $job->id,
            'client_id' => $job->client_id,
            'cart_id' => $job->cart_id,
            'step' => $job->step,
            'status' => $job->status,
            'scheduled_at' => optional($job->scheduled_at)?->toIso8601String(),
            'sent_at' => optional($job->sent_at)?->toIso8601String(),
            'attempts' => $job->attempts,
            'last_error' => $job->last_error,
            'metadata' => $job->metadata,
            'resume_url' => $this->recoveryService->buildResumeLink($cart, $client, $job->step),
            'cart' => [
                'customer_name' => $cart->customer_name,
                'customer_phone' => $cart->customer_phone,
                'total' => $cart->total,
                'status' => $cart->status,
                'provider_charge_id' => $cart->provider_charge_id,
            ],
            'client' => [
                'id' => $client->id,
                'name' => $client->name,
                'whatsapp_phone' => $client->whatsapp_phone,
                'meta_phone_id' => $client->meta_phone_id,
                'meta_access_token' => $client->meta_access_token_decrypted,
            ],
        ];
    }
}
