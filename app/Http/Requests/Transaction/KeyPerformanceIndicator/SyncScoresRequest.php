<?php

namespace App\Http\Requests\Transaction\KeyPerformanceIndicator;

use Illuminate\Contracts\Validation\ValidationRule;
use App\Enums\KeyPerformanceIndicator\ScoreOperator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SyncScoresRequest extends FormRequest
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
            'scores' => ['required', 'array', 'min:1', 'max:20'],
            'scores.*.score_level' => ['required', 'integer', 'min:0', 'max:100', 'distinct'],
            'scores.*.operator' => ['required', Rule::enum(ScoreOperator::class)],
            'scores.*.value_1' => ['required', 'numeric', 'between:-999999999,999999999'],
            'scores.*.value_2' => ['nullable', 'numeric', 'between:-999999999,999999999'],
            'scores.*.color' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            foreach ((array) $this->input('scores', []) as $i => $row) {
                $operator = $row['operator'] ?? null;
                $value2 = $row['value_2'] ?? null;
                $hasValue2 = $value2 !== null && $value2 !== '';

                if ($operator === 'between') {
                    if (! $hasValue2) {
                        $validator->errors()->add("scores.$i.value_2", 'value_2 wajib diisi untuk operator between.');
                    } elseif ((float) $value2 < (float) ($row['value_1'] ?? 0)) {
                        $validator->errors()->add("scores.$i.value_2", 'value_2 tidak boleh lebih kecil dari value_1.');
                    }
                } elseif ($hasValue2) {
                    $validator->errors()->add("scores.$i.value_2", 'value_2 hanya dipakai untuk operator between.');
                }
            }
        });
    }
}
