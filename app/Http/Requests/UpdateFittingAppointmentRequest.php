<?php

namespace App\Http\Requests;

use App\Enums\FittingStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFittingAppointmentRequest extends FormRequest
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
            'status' => ['required', Rule::in([
                FittingStatus::Accepted->value,
                FittingStatus::Declined->value,
                FittingStatus::RescheduleRequested->value,
            ])],
            'requested_scheduled_at' => ['nullable', 'required_if:status,'.FittingStatus::RescheduleRequested->value, 'date', 'after:now'],
            'response_note' => ['nullable', 'required_if:status,'.FittingStatus::RescheduleRequested->value, 'string', 'max:1000'],
        ];
    }
}
