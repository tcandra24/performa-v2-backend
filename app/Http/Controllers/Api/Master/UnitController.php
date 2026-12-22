<?php

namespace App\Http\Controllers\Api\Master;

use Illuminate\Validation\Rule;
use App\Models\Master\Unit;

class UnitController extends MasterController
{
    public const TYPES = ['percent', 'unit_inverse', 'unit_direct', 'yes_no'];

    protected function modelClass(): string
    {
        return Unit::class;
    }

    protected function label(): string
    {
        return 'satuan';
    }

    public function extraRules(): array
    {
        return [
            'symbol' => ['nullable', 'string', 'max:20'],
            'type' => ['sometimes', Rule::in(self::TYPES)],
        ];
    }
}
