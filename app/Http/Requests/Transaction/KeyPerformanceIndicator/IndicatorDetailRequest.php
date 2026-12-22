<?php

namespace App\Http\Requests\Transaction\KeyPerformanceIndicator;

use Illuminate\Contracts\Validation\ValidationRule;
use App\Enums\KeyPerformanceIndicator\Direction;
use App\Enums\KeyPerformanceIndicator\Rule as IndicatorRule;
use App\Enums\KeyPerformanceIndicator\ScoreBasis;
use App\Models\Transaction\KeyPerformanceIndicator\IndicatorDetail;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class IndicatorDetailRequest extends FormRequest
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
        // Rule boolean hanya masuk akal dengan nilai aktual (0/1)
        if ($this->input('rule') === 'boolean' && ! $this->has('score_basis')) {
            $this->merge(['score_basis' => 'value']);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'name' => [$required, 'string', 'max:255'],
            'unit_id' => [$required, 'uuid', Rule::exists('master_units', 'id')],
            'description' => ['nullable', 'string', 'max:2000'],
            'formula' => ['nullable', 'string', 'max:2000'],
            'target' => [$required, 'numeric', 'min:0', 'max:999999999'],
            'weight' => [$required, 'numeric', 'min:0', 'max:100'],
            'rule' => [$required, Rule::enum(IndicatorRule::class)],
            'direction' => ['sometimes', Rule::enum(Direction::class)],
            'score_basis' => ['sometimes', Rule::enum(ScoreBasis::class)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var IndicatorDetail|null $current */
            $current = $this->route('detail');

            $rule = $this->input('rule', $current?->rule?->value);
            $basis = $this->input('score_basis', $current?->score_basis?->value ?? 'achievement');
            $target = $this->input('target', $current?->target);

            if ($rule === 'boolean' && $basis !== 'value') {
                $validator->errors()->add('score_basis', 'Rule boolean harus memakai score_basis "value".');
            }

            if ($basis === 'achievement' && (float) $target <= 0) {
                $validator->errors()->add(
                    'target',
                    'Target harus lebih dari 0 jika skor dihitung dari persentase pencapaian.'
                );
            }
        });
    }
}
