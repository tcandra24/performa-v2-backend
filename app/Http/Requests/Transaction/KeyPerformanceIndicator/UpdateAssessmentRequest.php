<?php

namespace App\Http\Requests\Transaction\KeyPerformanceIndicator;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAssessmentRequest extends FormRequest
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
            'note' => ['sometimes', 'nullable', 'string', 'max:2000'],

            'details' => ['sometimes', 'array', 'max:100'],
            'details.*.indicator_detail_id' => ['required', 'uuid', 'distinct'],
            // null = hapus nilai detail tersebut
            'details.*.value' => ['present', 'nullable', 'numeric', 'between:-999999999,999999999'],

            // Tidak boleh diubah setelah dibuat
            'employee_id' => ['prohibited'],
            'indicator_id' => ['prohibited'],
            'month' => ['prohibited'],
            'year' => ['prohibited'],
            'status' => ['prohibited'],
            'total' => ['prohibited'],
        ];
    }
}
