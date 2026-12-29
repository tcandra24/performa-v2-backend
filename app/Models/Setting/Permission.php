<?php

namespace App\Models\Setting;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Spatie\Permission\Models\Permission as SpatiePermission;
use Illuminate\Database\Eloquent\Attributes\Table;

#[Table('setting_permissions')]
class Permission extends SpatiePermission
{
    use Auditable;
    use HasUuids;
}
