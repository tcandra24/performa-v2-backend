<?php

namespace App\Http\Requests\Master;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

use App\Models\Master\EmployeePlacement;

class UpdatePlacementRequest extends FormRequest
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
        /** @var EmployeePlacement $placement */
        $placement = $this->route('placement');

        $start = $this->input('start_date', $placement->start_date->toDateString());

        return [
            'start_date' => ['sometimes', 'date'],
            'end_date' => ['sometimes', 'nullable', 'date', 'after_or_equal:'.$start],

            // Node dan status primer tidak diubah: tutup penempatan ini lalu buat yang baru
            'org_node_id' => ['prohibited'],
            'is_primary' => ['prohibited'],
        ];
    }
}
