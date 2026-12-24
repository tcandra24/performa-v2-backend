<?php

namespace App\Http\Requests\Setting;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['guard_name' => 'web']);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9._-]+$/', Rule::unique('setting_roles', 'name')->where('guard_name', 'web')],
            'guard_name' => ['required', 'string'],
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string', Rule::exists('setting_permissions', 'name')],
        ];
    }
}
