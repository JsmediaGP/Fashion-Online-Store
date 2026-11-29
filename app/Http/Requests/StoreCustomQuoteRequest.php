<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCustomQuoteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'line_items' => ['required', 'array', 'min:1', 'max:10'],
            'line_items.*.description' => ['required', 'string', 'max:200'],
            'line_items.*.amount' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'production_days' => ['required', 'integer', 'min:1', 'max:365'],
            'expected_completion_date' => ['nullable', 'date', 'after_or_equal:today'],
            'expires_at' => ['required', 'date', 'after:today'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ];
    }
}
