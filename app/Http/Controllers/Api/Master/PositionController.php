<?php

namespace App\Http\Controllers\Api\Master;

use App\Models\Master\Position;

class PositionController extends MasterController
{
    protected function modelClass(): string
    {
        return Position::class;
    }

    protected function label(): string
    {
        return 'jabatan';
    }

    public function extraRules(): array
    {
        return [
            'level' => ['nullable', 'string', 'max:100'],
        ];
    }
}
