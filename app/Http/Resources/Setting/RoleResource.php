<?php

namespace App\Http\Resources\Setting;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoleResource extends JsonResource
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
            'guard_name' => $this->guard_name,
            'created_at' => $this->created_at,
            'users_count' => $this->whenHas('users_count'),
            'users_preview' => $this->whenHas('users_preview'),
            'permissions' => PermissionResource::collection($this->whenLoaded('permissions'))
        ];
    }
}
