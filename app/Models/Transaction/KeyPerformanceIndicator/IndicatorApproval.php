<?php

namespace App\Models\Transaction\KeyPerformanceIndicator;

use App\Models\Master\Branch;
use App\Models\Master\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;

#[Table('transaction_kpi_indicator_approvals')]
#[Fillable(['user_id', 'level', 'branch_id', 'company_id'])]
class IndicatorApproval extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return ['level' => 'integer'];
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
