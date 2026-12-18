<?php

namespace App\Http\Requests\Transaction\KeyPerformanceIndicator;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncApprovalSettingRequest extends FormRequest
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
            'company_id' => ['required', 'uuid', Rule::exists('master_companies', 'id')],
            'branch_id' => ['required', 'uuid', Rule::exists('master_branches', 'id')],
            'levels' => ['present', 'array', 'max:3'],
            'levels.*.level' => ['required', 'integer', 'between:1,3', 'distinct'],
            'levels.*.user_id' => ['required', 'uuid', Rule::exists('setting_users', 'id'), 'distinct'],
        ];
    }

    public function messages(): array
    {
        return [
            'levels.*.level.distinct' => 'Level approval tidak boleh dobel.',
            'levels.*.user_id.distinct' => 'Satu user tidak boleh menjadi approver di lebih dari satu level.',
        ];
    }
}
