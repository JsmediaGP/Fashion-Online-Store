<?php

namespace App\Http\Requests;

use App\Enums\IdentityDocument;
use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitPayoutAccountRequest extends FormRequest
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
            'bank_code' => ['required', 'string', Rule::in(array_map('strval', array_keys((array) config('marketplace.banks'))))],
            'account_number' => ['required', 'digits:10'],
            'account_name' => ['required', 'string', 'max:120'],
            'identity_document' => ['required', Rule::enum(IdentityDocument::class)],
            'document' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'password' => ['required', 'string', 'current_password'],
        ];
    }
}
