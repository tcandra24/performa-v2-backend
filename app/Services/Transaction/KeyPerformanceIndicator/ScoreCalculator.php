<?php

namespace App\Services\Transaction\KeyPerformanceIndicator;

use App\Enums\KeyPerformanceIndicator\Direction;
use App\Enums\KeyPerformanceIndicator\ScoreBasis;
use App\Models\Transaction\KeyPerformanceIndicator\IndicatorDetail;
use Illuminate\Validation\ValidationException;

/**
 * Menghitung skor satu detail indikator. Semua perhitungan dilakukan di server.
 */
class ScoreCalculator
{
    /**
     * @return array{achievement: float|null, score_level: int, score_color: string|null, weighted_score: float}
     */
    public function calculate(IndicatorDetail $detail, float $value): array
    {
        $achievement = null;
        $input = $value;

        if ($detail->score_basis === ScoreBasis::Achievement) {
            $achievement = $this->achievement($detail->direction, $value, (float) $detail->target);
            $input = $achievement;
        }

        // Rentang skor berpresisi 3 desimal, jadi nilai dibulatkan dulu sebelum dicocokkan
        $input = round($input, 3);

        foreach ($detail->scores as $score) {
            if ($score->matches($input)) {
                return [
                    'achievement' => $achievement,
                    'score_level' => $score->score_level,
                    'score_color' => $score->color,
                    'weighted_score' => round($score->score_level * (float) $detail->weight / 100, 3),
                ];
            }
        }

        throw ValidationException::withMessages([
            'value' => ["Tidak ada aturan skor untuk nilai {$input} pada indikator ini."],
        ]);
    }

    /**
     * Persentase pencapaian terhadap target, minimal 0.
     * higher_better: nilai / target x 100.
     * lower_better : (2 x target - nilai) / target x 100.
     */
    public function achievement(Direction $direction, float $value, float $target): float
    {
        if ($target <= 0) {
            throw ValidationException::withMessages([
                'value' => ['Target indikator harus lebih dari 0 untuk dihitung sebagai persentase pencapaian.'],
            ]);
        }

        $raw = $direction === Direction::HigherBetter
            ? $value / $target * 100
            : (2 * $target - $value) / $target * 100;

        return max(0.0, round($raw, 3));
    }
}
