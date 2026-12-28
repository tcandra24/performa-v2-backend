<?php

namespace App\Http\Resources\Master;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Enums\Master\EmploymentType;

class EmployeeResource extends JsonResource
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
            'nik' => $this->nik,
            'email' => $this->email,
            'employment_type' => $this->employment_type,
            'is_active' => $this->is_active,
            'company_id' => $this->company_id,
            'branch_id' => $this->branch_id,
            'department_id' => $this->department_id,
            'position_id' => $this->position_id,
            'company' => new MasterResource($this->whenLoaded('company')),
            'branch' => new MasterResource($this->whenLoaded('branch')),
            'department' => new MasterResource($this->whenLoaded('department')),
            'position' => new MasterResource($this->whenLoaded('position')),
            'active_placements' => EmployeePlacementResource::collection($this->whenLoaded('activePlacements')),
            'account_id' => $this->whenLoaded('user', fn () => $this->user?->id),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
