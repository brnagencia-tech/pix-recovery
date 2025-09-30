<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CartCreatedRequest;
use App\Services\CartRecoveryService;
use App\Support\WebhookValidator;
use Illuminate\Http\JsonResponse;

class CartWebhookController extends Controller
{
    public function __construct(private readonly CartRecoveryService $recoveryService)
    {
    }

    public function store(CartCreatedRequest $request): JsonResponse
    {
        WebhookValidator::ensureValid($request);

        $cart = $this->recoveryService->handleCartCreated($request->validated())->load('client', 'recoveryJobs');

        return response()->json([
            'cart' => $this->transformCart($cart),
            'jobs' => $cart->recoveryJobs->map(fn ($job) => $this->transformJob($job))->all(),
        ], 201);
    }

    private function transformCart($cart): array
    {
        return [
            'id' => $cart->id,
            'client_id' => $cart->client_id,
            'customer_name' => $cart->customer_name,
            'customer_phone' => $cart->customer_phone,
            'total' => $cart->total,
            'status' => $cart->status,
            'provider_charge_id' => $cart->provider_charge_id,
            'created_at' => $cart->created_at,
        ];
    }

    private function transformJob($job): array
    {
        return [
            'id' => $job->id,
            'step' => $job->step,
            'status' => $job->status,
            'scheduled_at' => $job->scheduled_at,
            'metadata' => $job->metadata,
        ];
    }
}
