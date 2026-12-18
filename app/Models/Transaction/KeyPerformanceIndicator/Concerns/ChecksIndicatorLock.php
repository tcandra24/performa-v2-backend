<?php

namespace App\Models\Transaction\KeyPerformanceIndicator\Concerns;

use App\Models\Transaction\KeyPerformanceIndicator\Indicator;
use LogicException;

/**
 * Mencegah perubahan detail/skor jika indikator induknya sudah terkunci
 * (terkunci = sudah dipakai pada penilaian).
 */
trait ChecksIndicatorLock
{
    abstract protected function owningIndicator(): ? Indicator;

    protected static function bootChecksIndicatorLock(): void
    {
        $guard = function ($model): void {
            if ($model->owningIndicator()?->is_lock) {
                throw new LogicException(
                    'Indikator sudah terkunci karena dipakai pada penilaian. Buat indikator baru sebagai penggantinya.'
                );
            }
        };

        static::saving($guard);
        static::deleting($guard);
    }
}
