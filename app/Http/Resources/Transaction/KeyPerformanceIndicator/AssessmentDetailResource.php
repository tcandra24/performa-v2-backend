<?php

namespace App\Http\Resources\Transaction\KeyPerformanceIndicator;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssessmentDetailResource extends JsonResource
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
            'indicator_detail_id' => $this->indicator_detail_id,
            'description' => $this->whenLoaded('indicatorDetail', fn () => $this->indicatorDetail->description),
            'unit' => $this->whenLoaded('indicatorDetail', fn () => $this->indicatorDetail->unit?->name),
            'value' => (float) $this->value,

            // Snapshot aturan saat dinilai
            'target' => (float) $this->target,
            'weight' => (float) $this->weight,
            'rule' => $this->rule->value,
            'direction' => $this->direction->value,
            'score_basis' => $this->score_basis->value,

            // Hasil hitung server
            'achievement' => $this->achievement !== null ? (float) $this->achievement : null,
            'score_level' => $this->score_level,
            'score_color' => $this->score_color,
            'weighted_score' => (float) $this->weighted_score,
        ];
    }
}
