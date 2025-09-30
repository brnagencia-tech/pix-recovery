<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CartRecoveryNoteController;
use App\Http\Controllers\Api\CartWebhookController;
use App\Http\Controllers\Api\ClientMetaCredentialController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\PixWebhookController;
use App\Http\Controllers\Api\RecoveryJobController;
use App\Http\Controllers\Api\WhatsappLogController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
    });
});

Route::middleware(['throttle:webhooks'])->group(function () {
    Route::post('webhook/cart-created', [CartWebhookController::class, 'store']);
    Route::post('webhook/pix', PixWebhookController::class);
});

Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('recovery-pending', [RecoveryJobController::class, 'index']);
    Route::patch('jobs/{job}', [RecoveryJobController::class, 'update']);

    Route::get('jobs/{job}/notes', [CartRecoveryNoteController::class, 'index']);
    Route::post('jobs/{job}/notes', [CartRecoveryNoteController::class, 'store']);

    Route::post('log-whatsapp', [WhatsappLogController::class, 'store']);

    Route::post('clients/{client}/meta-credentials', [ClientMetaCredentialController::class, 'store']);

    Route::get('dashboard/master', [DashboardController::class, 'master']);
    Route::get('dashboard/client/{client}', [DashboardController::class, 'client']);
});
