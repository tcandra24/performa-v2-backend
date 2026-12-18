<?php

namespace App\Http\Controllers\Api\Master;

use App\Models\Master\Branch;

class BranchController extends MasterController
{
    protected function modelClass(): string
    {
        return Branch::class;
    }

    protected function label(): string
    {
        return 'area';
    }
}
