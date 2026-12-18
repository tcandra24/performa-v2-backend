<?php

namespace App\Http\Controllers\Api\Master;

use App\Models\Master\Unit;

class UnitController extends MasterController
{
    protected function modelClass(): string
    {
        return Unit::class;
    }

    protected function label(): string
    {
        return 'satuan';
    }
}
