<?php

namespace App\Http\Controllers\Api\Master;

use App\Models\Master\Department;

class DepartmentController extends MasterController
{
    protected function modelClass(): string
    {
        return Department::class;
    }

    protected function label(): string
    {
        return 'departemen';
    }
}
