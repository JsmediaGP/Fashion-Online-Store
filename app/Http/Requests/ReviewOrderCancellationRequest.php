<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewOrderCancellationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return in_array($this->user()?->role, [UserRole::Staff, UserRole::Administrator], true);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['approve', 'reject', 'mark_refunded'])],
            'refund_amount' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'resolution_note' => ['nullable', 'required_if:action,reject', 'string', 'max:2000'],
            'refund_reference' => ['nullable', 'required_if:action,mark_refunded', 'string', 'max:120'],
        ];
    }
}
