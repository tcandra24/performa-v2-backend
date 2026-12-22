<?php

namespace App\Http\Resources\Transaction\KeyPerformanceIndicator;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

use App\Http\Resources\Master\MasterResource;

class IndicatorDetailResource extends JsonResource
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
            'indicator_id' => $this->indicator_id,
            'name' => $this->name,
            'unit_id' => $this->unit_id,
            'unit' => new MasterResource($this->whenLoaded('unit')),
            'description' => $this->description,
            'formula' => $this->formula,
            'target' => (float) $this->target,
            'weight' => (float) $this->weight,
            'rule' => $this->rule,
            'direction' => $this->direction,
            'score_basis' => $this->score_basis,
            'scores' => IndicatorDetailScoreResource::collection($this->whenLoaded('scores')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
