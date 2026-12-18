<?php

namespace App\Enums\KeyPerformanceIndicator;

enum ScoreOperator: string
{
    case Equal = '=';
    case GreaterOrEqual = '>=';
    case LessOrEqual = '<=';
    case Greater = '>';
    case Less = '<';
    case Between = 'between';

    /**
     * Cocokkan nilai dengan aturan skor.
     * Between memakai rentang value_1 s/d value_2 (kedua ujung termasuk).
     */
    public function matches(float $input, float $value1, ?float $value2 = null): bool
    {
        return match ($this) {
            self::Equal => abs($input - $value1) < 0.0005,
            self::GreaterOrEqual => $input >= $value1,
            self::LessOrEqual => $input <= $value1,
            self::Greater => $input > $value1,
            self::Less => $input < $value1,
            self::Between => $value2 !== null && $input >= $value1 && $input <= $value2,
        };
    }
}
