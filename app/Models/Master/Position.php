<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;

#[Fillable(['name', 'is_active', 'level'])]
#[Table('master_positions')]
class Position extends MasterModel
{
    //
}
