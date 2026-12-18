<?php

namespace App\Http\Requests\Transaction\KeyPerformanceIndicator;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssessmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'uuid', Rule::exists('master_employees', 'id')],
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'between:2000,2100'],
            'note' => ['nullable', 'string', 'max:2000'],

            // Boleh dikosongkan dulu; nilai bisa diisi bertahap lewat update
            'details' => ['sometimes', 'array', 'max:100'],
            'details.*.indicator_detail_id' => ['required', 'uuid', 'distinct'],
            'details.*.value' => ['required', 'numeric', 'between:-999999999,999999999'],
        ];
    }
}
