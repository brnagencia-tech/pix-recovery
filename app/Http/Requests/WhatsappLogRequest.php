<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class WhatsappLogRequest extends FormRequest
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
            'job_id' => ['nullable', 'integer', 'exists:cart_recovery_jobs,id'],
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'cart_id' => ['required', 'integer', 'exists:carts,id'],
            'to_phone' => ['required', 'string', 'regex:/^\+?[1-9]\d{7,14}$/'],
            'message_type' => ['required', 'string', 'max:120'],
            'payload' => ['required', 'array'],
            'meta_response' => ['nullable', 'array'],
            'status' => ['required', 'string', 'max:60'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('to_phone')) {
            $digits = preg_replace('/\D+/', '', (string) $this->input('to_phone'));

            if ($digits) {
                $digits = ltrim($digits, '0');

                if (! str_starts_with($digits, '55') && strlen($digits) === 11) {
                    $digits = '55' . $digits;
                }

                $this->merge([
                    'to_phone' => '+' . $digits,
                ]);
            }
        }
    }
}
