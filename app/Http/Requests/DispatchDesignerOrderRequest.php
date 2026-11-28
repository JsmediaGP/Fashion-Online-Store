<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Validator;

class DispatchDesignerOrderRequest extends FormRequest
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
            'tracking_reference' => ['nullable', 'string', 'max:120'],
            'waybill_number' => ['nullable', 'string', 'max:120'],
            'expected_delivery_at' => ['required', 'date', 'after_or_equal:today'],
            'fulfilment_note' => ['nullable', 'string', 'max:500'],
            'dispatch_proof' => [
                'required',
                File::types(['jpg', 'jpeg', 'png', 'webp', 'pdf'])->max('5mb'),
                'extensions:jpg,jpeg,png,webp,pdf',
            ],
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if (blank($this->input('tracking_reference')) && blank($this->input('waybill_number'))) {
                $validator->errors()->add('tracking_reference', 'Enter a tracking reference or waybill number.');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'dispatch_proof.required' => 'Upload the dispatch or waybill proof.',
            'expected_delivery_at.after_or_equal' => 'The expected delivery date cannot be in the past.',
        ];
    }
}
