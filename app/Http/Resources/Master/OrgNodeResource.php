<?php

namespace App\Http\Resources\Master;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrgNodeResource extends JsonResource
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
            'company_id' => $this->company_id,
            'branch_id' => $this->branch_id,
            'department_id' => $this->department_id,
            'position_id' => $this->position_id,
            'slot' => $this->slot,
            'parent_id' => $this->parent_id,
            'name' => $this->name,
            'is_active' => $this->is_active,
            'company' => new MasterResource($this->whenLoaded('company')),
            'branch' => new MasterResource($this->whenLoaded('branch')),
            'department' => new MasterResource($this->whenLoaded('department')),
            'position' => new MasterResource($this->whenLoaded('position')),
            'children_count' => $this->whenCounted('children'),
            'employees' => $this->whenLoaded('activePlacements', fn () => $this->activePlacements
                ->map(fn ($placement) => [
                    'id' => $placement->employee_id,
                    'name' => $placement->employee?->name,
                    'is_primary' => $placement->is_primary,
                ])
                ->values()),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
