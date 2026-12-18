<?php

namespace App\Http\Requests\Transaction\KeyPerformanceIndicator;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIndicatorRequest extends FormRequest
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
            'company_id' => ['required', 'uuid', Rule::exists('master_companies', 'id')],
            'branch_id' => ['required', 'uuid', Rule::exists('master_branches', 'id')],
            'department_id' => ['required', 'uuid', Rule::exists('master_departments', 'id')],
            'position_id' => ['required', 'uuid', Rule::exists('master_positions', 'id')],

            // Dikelola sistem: versi baru lewat new-version, aktif lewat activate, kunci otomatis.
            'replaces_indicator_id' => ['prohibited'],
            'is_active' => ['prohibited'],
            'is_lock' => ['prohibited'],
        ];
    }
}
