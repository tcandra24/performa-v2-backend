<?php

namespace App\Models\Transaction\KeyPerformanceIndicator;

use App\Models\Concerns\Auditable;
use App\Models\Master\Company;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;

#[Table('kpi_company_settings')]
#[Fillable(['company_id', 'assessor_levels_up'])]
class CompanySetting extends Model
{
    use Auditable;
    use HasUuids;

    public const DEFAULT_ASSESSOR_LEVELS_UP = 2;

    protected function casts(): array
    {
        return ['assessor_levels_up' => 'integer'];
    }

    /** Berapa level di atas yang boleh ikut menilai untuk company tertentu. */
    public static function assessorLevelsUp(string $companyId): int
    {
        return (int) (static::query()
            ->where('company_id', $companyId)
            ->value('assessor_levels_up') ?? self::DEFAULT_ASSESSOR_LEVELS_UP);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
