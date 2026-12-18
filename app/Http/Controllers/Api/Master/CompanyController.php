<?php

namespace App\Http\Controllers\Api\Master;

use App\Models\Master\Company;

class CompanyController extends MasterController
{
    protected function modelClass(): string
    {
        return Company::class;
    }

    protected function label(): string
    {
        return 'perusahaan';
    }
}
