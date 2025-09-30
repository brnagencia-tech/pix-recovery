<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MetaCredentialsRequest extends FormRequest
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
            'meta_phone_id' => ['required', 'string', 'max:120'],
            'meta_access_token' => ['required', 'string'],
            'whatsapp_phone' => ['nullable', 'string', 'regex:/^\+?[1-9]\d{7,14}$/'],
            'config' => ['nullable', 'array'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('whatsapp_phone')) {
            $digits = preg_replace('/\D+/', '', (string) $this->input('whatsapp_phone'));

            if ($digits) {
                $digits = ltrim($digits, '0');

                if (! str_starts_with($digits, '55') && strlen($digits) === 11) {
                    $digits = '55' . $digits;
                }

                $this->merge([
                    'whatsapp_phone' => '+' . $digits,
                ]);
            }
        }
    }
}
