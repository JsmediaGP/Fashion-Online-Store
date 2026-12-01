<?php

namespace App\Http\Requests;

use App\Enums\FabricSource;
use App\Enums\FulfilmentMethod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomRequestRequest extends FormRequest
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
            'designer_profile_id' => ['required', 'integer', 'exists:designer_profiles,id'],
            'measurement_profile_id' => ['nullable', 'integer', 'exists:measurement_profiles,id'],
            'outfit_type' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:5000'],
            'occasion' => ['nullable', 'string', 'max:120'],
            'desired_date' => ['nullable', 'date', 'after_or_equal:today'],
            'color' => ['nullable', 'string', 'max:120'],
            'fabric_source' => ['required', Rule::enum(FabricSource::class)],
            'fabric_details' => ['nullable', 'string', 'max:2000'],
            'quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'budget_min' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'budget_max' => ['nullable', 'numeric', 'gte:budget_min', 'max:100000000'],
            'fulfilment_method' => ['required', Rule::enum(FulfilmentMethod::class)],
            'contact_name' => ['required', 'string', 'max:255'],
            'contact_email' => ['required', 'email', 'max:255'],
            'contact_phone' => ['required', 'string', 'max:40'],
            'address_line_one' => ['nullable', 'required_unless:fulfilment_method,pickup', 'string', 'max:255'],
            'address_line_two' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'required_unless:fulfilment_method,pickup', 'string', 'max:100'],
            'state' => ['nullable', 'required_unless:fulfilment_method,pickup', 'string', 'max:100'],
            'delivery_instructions' => ['nullable', 'string', 'max:2000'],
            'customer_note' => ['nullable', 'string', 'max:2000'],
            'save_address' => ['sometimes', 'boolean'],
            'measurements' => ['required_without:measurement_profile_id', 'array', 'min:1'],
            'measurements.*' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'measurement_unit' => ['required_without:measurement_profile_id', 'nullable', 'in:inches,centimetres'],
            'reference_images' => ['nullable', 'array', 'max:6'],
            'reference_images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
