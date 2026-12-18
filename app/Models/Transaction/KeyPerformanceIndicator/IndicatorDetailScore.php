<?php

namespace App\Models\Transaction\KeyPerformanceIndicator;

use App\Enums\KeyPerformanceIndicator\ScoreOperator;
use App\Models\Transaction\KeyPerformanceIndicator\Concerns\ChecksIndicatorLock;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;

#[Table('transaction_kpi_indicator_detail_scores')]
#[Fillable(['indicator_detail_id', 'score_level', 'operator', 'value_1', 'value_2', 'color'])]
class IndicatorDetailScore extends Model
{
    use ChecksIndicatorLock, HasUuids;

    protected function casts(): array
    {
        return [
            'score_level' => 'integer',
            'operator' => ScoreOperator::class,
            'value_1' => 'decimal:3',
            'value_2' => 'decimal:3',
        ];
    }

    protected function owningIndicator(): ?Indicator
    {
        return $this->detail?->indicator;
    }

    /** Apakah nilai (nilai aktual atau % pencapaian) masuk ke aturan skor ini. */
    public function matches(float $input): bool
    {
        return $this->operator->matches(
            $input,
            (float) $this->value_1,
            $this->value_2 !== null ? (float) $this->value_2 : null,
        );
    }

    public function detail(): BelongsTo
    {
        return $this->belongsTo(IndicatorDetail::class, 'indicator_detail_id');
    }
}
