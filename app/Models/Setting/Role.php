<?php

namespace App\Models\Setting;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Spatie\Permission\Models\Role as SpatieRole;
use Illuminate\Database\Eloquent\Attributes\Table;

#[Table('setting_roles')]
class Role extends SpatieRole
{
    use HasUuids;
}
