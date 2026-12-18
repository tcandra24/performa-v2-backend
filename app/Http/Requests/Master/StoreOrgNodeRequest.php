<?php

namespace App\Http\Requests\Master;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\Master\OrgNode;

use Closure;

class StoreOrgNodeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Default slot = 1 agar aturan unique tetap dicek
        $this->merge(['slot' => $this->input('slot', 1)]);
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
            'department_id' => ['required', 'uuid', Rule::exists('master_departments', 'id')],
            'position_id' => ['required', 'uuid', Rule::exists('master_positions', 'id')],
            'slot' => [
                'required', 'integer', 'min:1', 'max:255',
                Rule::unique('master_org_nodes')->where(fn ($q) => $q
                    ->where('company_id', $this->input('company_id'))
                    ->where('branch_id', $this->input('branch_id'))
                    ->where('department_id', $this->input('department_id'))
                    ->where('position_id', $this->input('position_id'))),
            ],
            'parent_id' => [
                'nullable', 'uuid', Rule::exists('master_org_nodes', 'id'),
                function (string $attribute, mixed $value, Closure $fail) {
                    $parentCompany = OrgNode::query()->whereKey($value)->value('company_id');

                    if ($parentCompany !== null && $parentCompany !== $this->input('company_id')) {
                        $fail('Atasan harus berada pada company yang sama.');
                    }
                },
            ],
            'name' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'slot.unique' => 'Node dengan kombinasi company, branch, department, position, dan slot ini sudah ada. Gunakan slot lain.',
        ];
    }
}
