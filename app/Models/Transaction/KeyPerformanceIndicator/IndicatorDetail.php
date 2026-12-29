<?php

namespace App\Models\Transaction\KeyPerformanceIndicator;

use App\Models\Concerns\Auditable;
use App\Enums\KeyPerformanceIndicator\Direction;
use App\Enums\KeyPerformanceIndicator\Rule;
use App\Enums\KeyPerformanceIndicator\ScoreBasis;
use App\Models\Transaction\KeyPerformanceIndicator\Concerns\ChecksIndicatorLock;
use App\Models\Master\Unit;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;

#[Table('transaction_kpi_indicator_details')]
#[Fillable(['indicator_id', 'name', 'unit_id', 'description', 'formula', 'target', 'weight', 'rule', 'direction', 'score_basis'])]
class IndicatorDetail extends Model
{
    use Auditable;
    use ChecksIndicatorLock, HasUuids;

    protected function casts(): array
    {
        return [
            'target' => 'decimal:3',
            'weight' => 'decimal:3',
            'rule' => Rule::class,
            'direction' => Direction::class,
            'score_basis' => ScoreBasis::class,
        ];
    }

    protected function owningIndicator(): ?Indicator
    {
        return $this->indicator;
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(Indicator::class, 'indicator_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(IndicatorDetailScore::class, 'indicator_detail_id')->orderBy('score_level');
    }
}
