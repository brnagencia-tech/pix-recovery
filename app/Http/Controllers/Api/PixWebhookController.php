<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PixWebhookRequest;
use App\Services\CartRecoveryService;
use App\Support\WebhookValidator;
use Illuminate\Http\JsonResponse;

class PixWebhookController extends Controller
{
    public function __construct(private readonly CartRecoveryService $recoveryService)
    {
    }

    public function __invoke(PixWebhookRequest $request): JsonResponse
    {
        WebhookValidator::ensureValid($request);

        $result = $this->recoveryService->handlePixNotification($request->validated());

        $statusCode = $result['status'] === 'ignored' ? 202 : 200;

        return response()->json($result, $statusCode);
    }
}
