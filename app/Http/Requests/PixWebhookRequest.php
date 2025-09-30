<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PixWebhookRequest extends FormRequest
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
            'provider' => ['required', 'string', 'max:120'],
            'provider_charge_id' => ['required', 'string', 'max:160'],
            'status' => ['required', 'string', 'max:60'],
            'cart_id' => ['nullable', 'integer', 'exists:carts,id'],
            'payload' => ['nullable', 'array'],
            'payload.*' => [],
        ];
    }
}
