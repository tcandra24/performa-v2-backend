<?php

namespace App\Models\Transaction\KeyPerformanceIndicator;

use App\Models\Concerns\Auditable;
use App\Models\Master\Branch;
use App\Models\Master\Company;
use App\Models\Master\Department;
use App\Models\Master\Employee;
use App\Models\Master\OrgNode;
use App\Models\Master\Position;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;

#[Table('kpi_assessor_grants')]
#[Fillable(['assessor_employee_id', 'assessor_node_id', 'company_id', 'branch_id', 'department_id', 'position_id', 'valid_from', 'valid_to', 'is_active', 'note', 'created_by'])]
class AssessorGrant extends Model
{
    use Auditable;
    use HasUuids;

    protected function casts(): array
    {
        return [
            'valid_from' => 'date',
            'valid_to' => 'date',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Tepat salah satu: karyawan tertentu atau node.
        static::saving(function (AssessorGrant $grant): void {
            $filled = (int) filled($grant->assessor_employee_id) + (int) filled($grant->assessor_node_id);

            if ($filled !== 1) {
                throw new InvalidArgumentException(
                    'Isi tepat salah satu: assessor_employee_id atau assessor_node_id.'
                );
            }
        });
    }

    public function scopeActiveOn(Builder $query, ?CarbonInterface $date = null): Builder
    {
        $day = ($date ?? now())->toDateString();

        return $query
            ->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('valid_from')->orWhere('valid_from', '<=', $day))
            ->where(fn (Builder $q) => $q->whereNull('valid_to')->orWhere('valid_to', '>=', $day));
    }

    public function assessorEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'assessor_employee_id');
    }

    public function assessorNode(): BelongsTo
    {
        return $this->belongsTo(OrgNode::class, 'assessor_node_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
