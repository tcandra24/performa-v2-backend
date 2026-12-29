<?php

namespace App\Models\Transaction\KeyPerformanceIndicator;

use App\Models\Concerns\Auditable;
use App\Enums\KeyPerformanceIndicator\Status;
use App\Models\Master\Branch;
use App\Models\Master\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;

#[Table('transaction_kpi_assessment_approvals')]
#[Fillable(['assessment_id', 'revision', 'level', 'user_id', 'status', 'note', 'acted_at', 'branch_id', 'company_id'])]
class AssessmentApproval extends Model
{
    use Auditable;
    use HasUuids;

    protected function casts(): array
    {
        return [
            'revision' => 'integer',
            'level' => 'integer',
            'status' => Status::class,
            'acted_at' => 'datetime',
        ];
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'assessment_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
