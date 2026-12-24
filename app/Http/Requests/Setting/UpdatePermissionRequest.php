<?php

namespace App\Http\Requests\Setting;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePermissionRequest extends FormRequest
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
        $format = $this->input('name') === $this->route('permission')->name ? [] : ['regex:/^[a-z0-9._-]+$/'];

        return [
            'name' => ['required', 'string', 'max:255', ...$format, Rule::unique('setting_permissions', 'name')->where('guard_name', 'web')->ignore($this->route('permission'))],
            'guard_name' => ['required', 'string'],
        ];
    }
}
