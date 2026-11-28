<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SubmitDeliveryQuoteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::Designer;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'provider_name' => ['required', 'string', 'max:120'],
            'service_name' => ['nullable', 'string', 'max:120'],
            'origin_terminal' => ['nullable', 'string', 'max:255'],
            'destination_terminal' => ['nullable', 'string', 'max:255'],
            'delivery_fee' => ['required', 'numeric', 'min:0', 'max:1000000', 'decimal:0,2'],
            'packaging_fee' => ['nullable', 'numeric', 'min:0', 'max:100000', 'decimal:0,2'],
            'estimated_min_days' => ['required', 'integer', 'min:0', 'max:90'],
            'estimated_max_days' => ['required', 'integer', 'gte:estimated_min_days', 'max:90'],
            'expires_at' => ['required', 'date', 'after:today'],
            'designer_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'estimated_max_days.gte' => 'The maximum delivery estimate must be at least the minimum estimate.',
            'expires_at.after' => 'The delivery quote must remain valid beyond today.',
        ];
    }
}
