<?php

namespace App\Http\Requests\Master;

use Illuminate\Validation\Rule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use App\Enums\Master\EmploymentType;

class UpdateEmployeeRequest extends FormRequest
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
            'name' => ['sometimes', 'string', 'max:255'],
            'nik' => ['sometimes', 'nullable', 'string', 'max:50', Rule::unique('master_employees', 'nik')->ignore($this->route('employee'))],
            'email' => ['sometimes', 'nullable', 'email', 'max:255', Rule::unique('master_employees', 'email')->ignore($this->route('employee'))],
            'employment_type' => ['nullable', 'string', 'max:20', Rule::enum(EmploymentType::class)],
            'is_active' => ['sometimes', 'boolean'],

            // Data organisasi hanya berubah lewat endpoint penempatan
            'org_node_id' => ['prohibited'],
            'company_id' => ['prohibited'],
            'branch_id' => ['prohibited'],
            'department_id' => ['prohibited'],
            'position_id' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        $message = 'Perubahan jabatan/unit dilakukan lewat endpoint penempatan karyawan.';

        return [
            'org_node_id.prohibited' => $message,
            'company_id.prohibited' => $message,
            'branch_id.prohibited' => $message,
            'department_id.prohibited' => $message,
            'position_id.prohibited' => $message,
        ];
    }
}
