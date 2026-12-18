<?php

namespace App\Http\Resources\Master;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeePlacementResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $today = today();

        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'org_node_id' => $this->org_node_id,
            'is_primary' => $this->is_primary,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'is_active' => $this->start_date->lte($today)
                && ($this->end_date === null || $this->end_date->gte($today)),
            'org_node' => new OrgNodeResource($this->whenLoaded('orgNode')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
