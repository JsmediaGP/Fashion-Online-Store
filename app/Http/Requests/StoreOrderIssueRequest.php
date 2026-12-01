<?php

namespace App\Http\Requests;

use App\Enums\IssueReason;
use App\Enums\IssueRemedy;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderIssueRequest extends FormRequest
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
            'reason' => ['required', Rule::enum(IssueReason::class)],
            'remedy' => ['required', Rule::enum(IssueRemedy::class)],
            'order_item_id' => ['nullable', 'integer'],
            'description' => ['required', 'string', 'min:20', 'max:2000'],
            'photos' => [Rule::requiredIf(! in_array($this->input('reason'), [IssueReason::ChangedMind->value, IssueReason::WrongMeasurements->value], true)), 'nullable', 'array', 'max:5'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['photos.required' => 'Add at least one photo showing the problem.'];
    }
}
