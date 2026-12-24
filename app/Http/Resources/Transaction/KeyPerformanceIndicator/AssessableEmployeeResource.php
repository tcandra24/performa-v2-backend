<?php

namespace App\Http\Resources\Transaction\KeyPerformanceIndicator;

use App\Http\Resources\Master\MasterResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssessableEmployeeResource extends JsonResource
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
            'employment_type' => $this->employment_type,
            'company' => new MasterResource($this->whenLoaded('company')),
            'branch' => new MasterResource($this->whenLoaded('branch')),
            'department' => new MasterResource($this->whenLoaded('department')),
            'position' => new MasterResource($this->whenLoaded('position')),

            // Alasan user boleh menilai: hierarchy | grant | both
            'access' => [
                'via' => $this->access['via'],
                'hierarchy_level' => $this->access['hierarchy_level'],
                'grant_ids' => $this->access['grant_ids'],
            ],
        ];
    }
}
