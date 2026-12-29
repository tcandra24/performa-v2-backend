<?php

namespace App\Models\Transaction\KeyPerformanceIndicator;

use App\Models\Concerns\Auditable;
use App\Enums\KeyPerformanceIndicator\Status;
use App\Models\Master\Branch;
use App\Models\Master\Company;
use App\Models\Master\Department;
use App\Models\Master\Employee;
use App\Models\Master\Position;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;

#[Table('transaction_kpi_assessment')]
#[Fillable(['indicator_id', 'employee_id', 'company_id', 'branch_id', 'department_id', 'position_id', 'month', 'year', 'total', 'note', 'status', 'revision', 'assessed_by', 'updated_by', 'submitted_at', 'approved_at'])]
class Assessment extends Model
{
    use Auditable;
    use HasUuids;

    protected function casts(): array
    {
        return [
            'month' => 'integer',
            'year' => 'integer',
            'total' => 'decimal:3',
            'revision' => 'integer',
            'status' => Status::class,
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function scopeForPeriod(Builder $query, int $month, int $year): Builder
    {
        return $query->where('month', $month)->where('year', $year);
    }

    /** Approval pada revisi yang sedang berjalan, urut berdasarkan level. */
    public function currentApprovals(): HasMany
    {
        return $this->approvals()->where('revision', $this->revision)->orderBy('level');
    }

    /** Approval berikutnya yang harus bertindak: level terendah yang masih waiting. */
    public function nextApproval(): ?AssessmentApproval
    {
        if ($this->status !== Status::Waiting) {
            return null;
        }

        return $this->currentApprovals()
            ->where('status', Status::Waiting->value)
            ->first();
    }

    /**
     * Boleh diubah/dihapus: draft, rejected, atau waiting selama belum ada
     * approver yang bertindak pada revisi ini.
     */
    public function isEditable(): bool
    {
        return match ($this->status) {
            Status::Draft, Status::Rejected => true,
            Status::Waiting => ! $this->currentApprovals()
                ->where('status', '!=', Status::Waiting->value)
                ->exists(),
            default => false,
        };
    }

    public function canDownloadPdf(): bool
    {
        return $this->status === Status::Approved;
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(Indicator::class, 'indicator_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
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

    public function assessedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessed_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function details(): HasMany
    {
        return $this->hasMany(AssessmentDetail::class, 'assessment_id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(AssessmentApproval::class, 'assessment_id');
    }
}
