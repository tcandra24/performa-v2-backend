<?php

namespace App\Models\Transaction\KeyPerformanceIndicator;

use App\Models\Concerns\Auditable;
use App\Enums\KeyPerformanceIndicator\Direction;
use App\Enums\KeyPerformanceIndicator\Rule;
use App\Enums\KeyPerformanceIndicator\ScoreBasis;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;

#[Table('transaction_kpi_assessment_details')]
#[Fillable(['assessment_id', 'indicator_detail_id', 'value', 'target', 'weight', 'rule', 'direction', 'score_basis', 'achievement', 'score_level', 'score_color', 'weighted_score'])]
class AssessmentDetail extends Model
{
    use Auditable;
    use HasUuids;

    protected function casts(): array
    {
        return [
            'value' => 'decimal:3',
            'target' => 'decimal:3',
            'weight' => 'decimal:3',
            'rule' => Rule::class,
            'direction' => Direction::class,
            'score_basis' => ScoreBasis::class,
            'achievement' => 'decimal:3',
            'score_level' => 'integer',
            'weighted_score' => 'decimal:3',
        ];
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'assessment_id');
    }

    public function indicatorDetail(): BelongsTo
    {
        return $this->belongsTo(IndicatorDetail::class, 'indicator_detail_id');
    }
}
