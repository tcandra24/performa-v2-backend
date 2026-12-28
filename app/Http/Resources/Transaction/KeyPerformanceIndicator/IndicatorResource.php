<?php

namespace App\Http\Resources\Transaction\KeyPerformanceIndicator;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

use App\Http\Resources\Master\MasterResource;

class IndicatorResource extends JsonResource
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
            'name' => $this->name,
            'company_id' => $this->company_id,
            'branch_id' => $this->branch_id,
            'department_id' => $this->department_id,
            'position_id' => $this->position_id,
            'replaces_indicator_id' => $this->replaces_indicator_id,
            'is_lock' => $this->is_lock,
            'is_active' => $this->is_active,
            'version' => $this->whenHas('version'),
            'company' => new MasterResource($this->whenLoaded('company')),
            'branch' => new MasterResource($this->whenLoaded('branch')),
            'department' => new MasterResource($this->whenLoaded('department')),
            'position' => new MasterResource($this->whenLoaded('position')),
            'details_count' => $this->whenCounted('details'),
            'total_weight' => $this->totalWeight(),
            'details' => IndicatorDetailResource::collection($this->whenLoaded('details')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    private function totalWeight(): ?float
    {
        // Saat detail dimuat, hitung langsung; saat daftar, pakai withSum('details', 'weight')
        if ($this->resource->relationLoaded('details')) {
            return round((float) $this->details->sum('weight'), 3);
        }

        $sum = $this->resource->getAttributes()['details_sum_weight'] ?? null;

        return $sum === null ? null : round((float) $sum, 3);
    }
}
