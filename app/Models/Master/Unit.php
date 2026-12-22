<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;

#[Fillable(['name', 'is_active', 'symbol', 'type'])]
#[Table('master_units')]
class Unit extends MasterModel
{
    //
}
