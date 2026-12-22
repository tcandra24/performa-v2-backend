<?php

namespace App\Http\Requests\Master;

use App\Http\Controllers\Api\Master\MasterController;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class MasterRequest extends FormRequest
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
        $name = $this->isMethod('POST') ? 'required' : 'sometimes';

        // Master tertentu (jabatan, satuan) menambah aturan lewat controllernya
        $controller = $this->route()?->getController();
        $extra = $controller instanceof MasterController ? $controller->extraRules() : [];

        return [
            'name' => [$name, 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            ...$extra,
        ];
    }
}
