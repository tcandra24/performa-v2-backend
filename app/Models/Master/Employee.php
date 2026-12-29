<?php

namespace App\Models\Master;

use App\Models\Concerns\Auditable;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Table('master_employees')]
#[Fillable(['name', 'nik', 'email', 'employment_type', 'department_id', 'position_id', 'branch_id', 'company_id', 'is_active'])]
class Employee extends Model
{
    use Auditable;
    use HasUuids;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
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

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'employee_id');
    }

    public function placements(): HasMany
    {
        return $this->hasMany(EmployeePlacement::class, 'employee_id');
    }

    /** Penempatan yang aktif hari ini (atau pada tanggal tertentu lewat scope activeOn). */
    public function activePlacements(): HasMany
    {
        return $this->placements()->activeOn();
    }

    /** Penempatan primer yang masih aktif (end_date kosong). */
    public function primaryPlacement(): HasOne
    {
        return $this->hasOne(EmployeePlacement::class, 'employee_id')
            ->where('is_primary', true)
            ->whereNull('end_date');
    }
}
