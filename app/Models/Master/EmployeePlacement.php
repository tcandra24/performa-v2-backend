<?php

namespace App\Models\Master;

use App\Models\Concerns\Auditable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;

#[Table('master_employee_placements')]
#[Fillable(['employee_id', 'org_node_id', 'is_primary', 'start_date', 'end_date'])]
class EmployeePlacement extends Model
{
    use Auditable;
    use HasUuids;

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    /** Penempatan yang berlaku pada tanggal tertentu (default: hari ini). */
    public function scopeActiveOn(Builder $query, ?CarbonInterface $date = null): Builder
    {
        $day = ($date ?? now())->toDateString();

        return $query
            ->where('start_date', '<=', $day)
            ->where(fn (Builder $q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $day));
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function orgNode(): BelongsTo
    {
        return $this->belongsTo(OrgNode::class, 'org_node_id');
    }
}
