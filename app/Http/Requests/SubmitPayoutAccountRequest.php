<?php

namespace App\Http\Requests;

use App\Contracts\BankDirectory;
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
            'bank_code' => ['required', 'string', Rule::in(array_map('strval', array_keys(app(BankDirectory::class)->banks())))],
            'account_number' => ['required', 'digits:10'],
            'password' => ['required', 'string', 'current_password'],
        ];
    }
}
