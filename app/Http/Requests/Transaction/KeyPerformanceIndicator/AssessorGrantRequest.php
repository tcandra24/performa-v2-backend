<?php

namespace App\Http\Requests\Transaction\KeyPerformanceIndicator;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Illuminate\Validation\Rule;

class AssessorGrantRequest extends FormRequest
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
            'assessor_employee_id' => ['nullable', 'uuid', Rule::exists('master_employees', 'id')],
            'assessor_node_id' => ['nullable', 'uuid', Rule::exists('master_org_nodes', 'id')],

            // Cakupan karyawan yang boleh dinilai; null = semua
            'company_id' => ['required', 'uuid', Rule::exists('master_companies', 'id')],
            'branch_id' => ['nullable', 'uuid', Rule::exists('master_branches', 'id')],
            'department_id' => ['nullable', 'uuid', Rule::exists('master_departments', 'id')],
            'position_id' => ['nullable', 'uuid', Rule::exists('master_positions', 'id')],

            'valid_from' => ['nullable', 'date'],
            'valid_to' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'is_active' => ['sometimes', 'boolean'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $filled = (int) filled($this->input('assessor_employee_id'))
                + (int) filled($this->input('assessor_node_id'));

            if ($filled !== 1) {
                $validator->errors()->add(
                    'assessor_employee_id',
                    'Isi tepat salah satu: assessor_employee_id atau assessor_node_id.'
                );
            }
        });
    }
}
