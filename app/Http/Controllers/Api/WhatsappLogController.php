<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\WhatsappLogRequest;
use App\Models\CartRecoveryJob;
use App\Models\WhatsappMessageLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class WhatsappLogController extends Controller
{
    public function store(WhatsappLogRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        if ($user->role !== UserRole::MASTER && $user->client_id !== $data['client_id']) {
            abort(403, 'Acesso negado para registrar logs de outro cliente.');
        }

        $log = WhatsappMessageLog::create($data);

        if (! empty($data['job_id'])) {
            $job = CartRecoveryJob::query()->find($data['job_id']);

            if ($job && $job->client_id === $data['client_id']) {
                $updates = [];

                if ($data['status'] === 'sent') {
                    $updates['status'] = CartRecoveryJob::STATUS_SENT;
                    $updates['sent_at'] = Carbon::now();
                }

                if ($data['status'] === 'failed') {
                    $updates['status'] = CartRecoveryJob::STATUS_PENDING;
                    $updates['attempts'] = $job->attempts + 1;
                    $updates['last_error'] = data_get($data, 'meta_response.error.message');
                }

                if ($updates) {
                    $job->fill($updates)->save();
                }
            }
        }

        return response()->json([
            'log_id' => $log->id,
        ], 201);
    }
}
