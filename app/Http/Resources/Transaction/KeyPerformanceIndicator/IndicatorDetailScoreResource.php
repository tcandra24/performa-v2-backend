<?php

namespace App\Http\Resources\Transaction\KeyPerformanceIndicator;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IndicatorDetailScoreResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'score_level' => $this->score_level,
            'operator' => $this->operator->value,
            'value_1' => (float) $this->value_1,
            'value_2' => $this->value_2 !== null ? (float) $this->value_2 : null,
            'color' => $this->color,
        ];
    }
}
