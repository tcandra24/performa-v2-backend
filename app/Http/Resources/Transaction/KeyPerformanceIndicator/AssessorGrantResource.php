<?php

namespace App\Http\Resources\Transaction\KeyPerformanceIndicator;

use App\Http\Resources\Master\MasterResource;
use App\Http\Resources\Master\OrgNodeResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssessorGrantResource extends JsonResource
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
            'assessor_employee_id' => $this->assessor_employee_id,
            'assessor_node_id' => $this->assessor_node_id,
            'company_id' => $this->company_id,
            'branch_id' => $this->branch_id,
            'department_id' => $this->department_id,
            'position_id' => $this->position_id,
            'valid_from' => $this->valid_from?->toDateString(),
            'valid_to' => $this->valid_to?->toDateString(),
            'is_active' => $this->is_active,
            'note' => $this->note,
            'created_by' => $this->created_by,
            'assessor_employee' => $this->whenLoaded('assessorEmployee', fn () => [
                'id' => $this->assessorEmployee->id,
                'name' => $this->assessorEmployee->name,
                'position' => $this->assessorEmployee->position?->name,
                'department' => $this->assessorEmployee->department?->name,
            ]),
            'assessor_node' => new OrgNodeResource($this->whenLoaded('assessorNode')),
            'company' => new MasterResource($this->whenLoaded('company')),
            'branch' => new MasterResource($this->whenLoaded('branch')),
            'department' => new MasterResource($this->whenLoaded('department')),
            'position' => new MasterResource($this->whenLoaded('position')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
