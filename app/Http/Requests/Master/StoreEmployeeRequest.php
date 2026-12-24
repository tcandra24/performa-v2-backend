<?php

namespace App\Http\Requests\Master;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Carbon;
use App\Enums\Master\EmploymentType;

class StoreEmployeeRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'org_node_id' => [
                'required', 'uuid',
                Rule::exists('master_org_nodes', 'id')->where('is_active', true),
            ],
            'start_date' => ['nullable', 'date', function ($attribute, $value, $fail) {
                if (
                    $value &&
                    $this->boolean('is_active', true) &&
                    Carbon::parse($value)->isFuture()
                ) {
                    $fail(
                        'Karyawan dengan tanggal penempatan di masa depan harus dibuat nonaktif.'
                    );
                }
            },],
            'nik' => ['nullable', 'string', 'max:50', Rule::unique('master_employees', 'nik')],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('master_employees', 'email')],
            'employment_type' => ['nullable', 'string', 'max:20', Rule::enum(EmploymentType::class)],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
