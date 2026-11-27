<?php

namespace App\Http\Requests;

use App\Enums\FulfilmentMethod;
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
        $requiresAddress = in_array(
            FulfilmentMethod::Delivery->value,
            array_values((array) $this->input('fulfilment_methods', [])),
            true,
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
            'state' => [Rule::requiredIf($requiresAddress), 'nullable', 'string', 'max:120'],
            'delivery_instructions' => ['nullable', 'string', 'max:500'],
            'customer_note' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'contact_email' => mb_strtolower(trim((string) $this->input('contact_email'))),
        ]);
    }
}
