<?php

namespace App\Models\Transaction\KeyPerformanceIndicator;

use App\Models\Concerns\Auditable;
use App\Models\Master\Branch;
use App\Models\Master\Company;
use App\Models\Master\Department;
use App\Models\Master\Position;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;

#[Table('transaction_kpi_indicators')]
#[Fillable(['name', 'department_id', 'position_id', 'branch_id', 'company_id', 'replaces_indicator_id', 'is_lock', 'is_active'])]
class Indicator extends Model
{
    use Auditable;
    use HasUuids;

    protected function casts(): array
    {
        return [
            'is_lock' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Indikator terkunci hanya boleh dinonaktifkan; selain itu harus lewat indikator baru.
        static::updating(function (Indicator $indicator): void {
            if (! $indicator->getOriginal('is_lock')) {
                return;
            }

            $changed = array_diff(array_keys($indicator->getDirty()), ['is_active', 'updated_at']);

            if ($changed !== []) {
                throw new LogicException(
                    'Indikator sudah terkunci karena dipakai pada penilaian. Buat indikator baru sebagai penggantinya.'
                );
            }
        });

        static::deleting(function (Indicator $indicator): void {
            if ($indicator->is_lock) {
                throw new LogicException('Indikator terkunci tidak bisa dihapus. Nonaktifkan saja.');
            }
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Kunci indikator (dipanggil saat pertama kali dipakai pada penilaian). */
    public function lock(): void
    {
        if (! $this->is_lock) {
            $this->update(['is_lock' => true]);
        }
    }

    public function totalWeight(): float
    {
        return (float) $this->details()->sum('weight');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function replaces(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaces_indicator_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(IndicatorDetail::class, 'indicator_id');
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class, 'indicator_id');
    }
}
