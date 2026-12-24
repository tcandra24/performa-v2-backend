<?php

namespace App\Http\Requests\Setting;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoleRequest extends FormRequest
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
        // format hanya diwajibkan bila nama diganti, agar data lama tetap bisa disimpan
        $format = $this->input('name') === $this->route('role')->name ? [] : ['regex:/^[a-z0-9._-]+$/'];

        return [
            'name' => ['required', 'string', 'max:255', ...$format, Rule::unique('setting_roles', 'name')->where('guard_name', 'web')->ignore($this->route('role'))],
            'guard_name' => ['required', 'string'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', Rule::exists('setting_permissions', 'name')],
        ];
    }
}
