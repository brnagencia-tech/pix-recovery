<?php

namespace App\Http\Requests;

use App\Models\CartRecoveryJob;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecoveryJobUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', 'string', Rule::in([
                CartRecoveryJob::STATUS_PENDING,
                CartRecoveryJob::STATUS_QUEUED,
                CartRecoveryJob::STATUS_SENT,
                CartRecoveryJob::STATUS_PAUSED,
                CartRecoveryJob::STATUS_SKIPPED,
            ])],
            'step' => ['nullable', 'string', Rule::in([
                CartRecoveryJob::STEP_INITIAL,
                CartRecoveryJob::STEP_AFTER_1H,
                CartRecoveryJob::STEP_AFTER_2H,
                CartRecoveryJob::STEP_AFTER_24H,
                CartRecoveryJob::STEP_AFTER_48H,
                CartRecoveryJob::STEP_DONE,
                CartRecoveryJob::STEP_CANCELLED,
            ])],
            'sent_at' => ['nullable', 'date'],
            'acknowledged_at' => ['nullable', 'date'],
            'finished_at' => ['nullable', 'date'],
            'attempts' => ['nullable', 'integer', 'min:0'],
            'last_error' => ['nullable', 'string'],
            'metadata' => ['nullable', 'array'],
            'assigned_to_user_id' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }
}
