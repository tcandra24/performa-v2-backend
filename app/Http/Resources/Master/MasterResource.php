<?php

namespace App\Http\Resources\Master;

use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MasterResource extends JsonResource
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
            'is_active' => $this->is_active,
            ...Arr::only($this->resource?->getAttributes() ?? [], ['level', 'symbol', 'type']),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
