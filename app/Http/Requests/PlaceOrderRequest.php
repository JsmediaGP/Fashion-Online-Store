<?php

namespace App\Http\Requests;

use App\Enums\FulfilmentMethod;
use App\Enums\NigeriaState;
use App\Models\User;
use App\Services\AuthenticationRedirector;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlaceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User
            && app(AuthenticationRedirector::class)->usesMarketplace($user);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $requiresAddress = collect((array) $this->input('fulfilment_methods', []))->contains(
            fn (mixed $method): bool => is_string($method)
                && FulfilmentMethod::tryFrom($method)?->requiresQuote() === true,
        );

        return [
            'contact_name' => ['required', 'string', 'max:120'],
            'contact_email' => ['required', 'email:rfc', 'max:255'],
            'contact_phone' => ['required', 'string', 'max:30'],
            'fulfilment_methods' => ['required', 'array', 'min:1'],
            'fulfilment_methods.*' => ['required', Rule::enum(FulfilmentMethod::class)],
            'address_line_one' => [Rule::requiredIf($requiresAddress), 'nullable', 'string', 'max:255'],
            'address_line_two' => ['nullable', 'string', 'max:255'],
            'city' => [Rule::requiredIf($requiresAddress), 'nullable', 'string', 'max:120'],
            'state' => [Rule::requiredIf($requiresAddress), 'nullable', Rule::enum(NigeriaState::class)],
            'delivery_instructions' => ['nullable', 'string', 'max:500'],
            'customer_note' => ['nullable', 'string', 'max:500'],
            'save_address' => ['sometimes', 'boolean'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'accept_terms' => ['accepted'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['accept_terms.accepted' => 'Tick the box to agree to the terms and returns policy.'];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'contact_email' => mb_strtolower(trim((string) $this->input('contact_email'))),
        ]);
    }
}
