<?php

namespace App\Http\Requests\Master;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\Master\OrgNode;

use Closure;

class UpdateOrgNodeRequest extends FormRequest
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
        /** @var OrgNode $node */
        $node = $this->route('org_node');

        return [
            // Identitas node tidak boleh diubah: buat node baru lalu pindahkan karyawan.
            'company_id' => ['prohibited'],
            'branch_id' => ['prohibited'],
            'department_id' => ['prohibited'],
            'position_id' => ['prohibited'],

            'slot' => [
                'sometimes', 'integer', 'min:1', 'max:255',
                Rule::unique('master_org_nodes')
                    ->ignore($node->getKey())
                    ->where(fn ($q) => $q
                        ->where('company_id', $node->company_id)
                        ->where('branch_id', $node->branch_id)
                        ->where('department_id', $node->department_id)
                        ->where('position_id', $node->position_id)),
            ],
            'parent_id' => [
                'sometimes', 'nullable', 'uuid', Rule::exists('master_org_nodes', 'id'),
                function (string $attribute, mixed $value, Closure $fail) use ($node) {
                    if ($value === $node->getKey()) {
                        $fail('Node tidak boleh menjadi atasan dirinya sendiri.');

                        return;
                    }

                    $parentCompany = OrgNode::query()->whereKey($value)->value('company_id');

                    if ($parentCompany !== null && $parentCompany !== $node->company_id) {
                        $fail('Atasan harus berada pada company yang sama.');
                    }
                },
            ],
            'name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_active' => [
                'sometimes', 'boolean',
                function (string $attribute, mixed $value, Closure $fail) use ($node) {
                    $active = filter_var($value, FILTER_VALIDATE_BOOLEAN);

                    if (! $active && $node->activePlacements()->exists()) {
                        $fail('Node masih memiliki karyawan aktif. Pindahkan penempatannya dulu.');
                    }
                },
            ],
        ];
    }
}
