<?php

namespace App\Http\Requests\Master;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePlacementRequest extends FormRequest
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
            'org_node_id' => [
                'required', 'uuid',
                Rule::exists('master_org_nodes', 'id')->where('is_active', true),
            ],
            'is_primary' => ['sometimes', 'boolean'],
            'start_date' => ['nullable', 'date'],
            'end_date' => [
                'nullable', 'date',
                'after_or_equal:'.($this->input('start_date') ?: now()->toDateString()),
            ],
        ];
    }
}
