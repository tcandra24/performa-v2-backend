<?php

namespace App\Services\Transaction\KeyPerformanceIndicator;

use App\Enums\KeyPerformanceIndicator\Rule as IndicatorRule;
use App\Enums\KeyPerformanceIndicator\ScoreOperator;

/**
 * Memeriksa tabel skor satu detail indikator:
 * - tumpang tindih (selalu salah)
 * - celah / nilai yang tidak punya skor (salah saat aktivasi)
 *
 * Semua nilai diubah ke bilangan bulat (x1000) karena data berpresisi 3 desimal,
 * sehingga "> 90" sama dengan ">= 90.001".
 */
class ScoreRuleChecker
{
    private const SCALE = 1000;

    private const NEG_INF = PHP_INT_MIN;

    private const POS_INF = PHP_INT_MAX;

    /**
     * @param  array<int, array{score_level: int|string, operator: string, value_1: mixed, value_2?: mixed}>  $rules
     * @return list<string>
     */
    public function overlaps(array $rules): array
    {
        $intervals = $this->intervals($rules);
        usort($intervals, fn (array $a, array $b) => $a['start'] <=> $b['start']);

        $problems = [];

        for ($i = 1; $i < count($intervals); $i++) {
            $prev = $intervals[$i - 1];
            $next = $intervals[$i];

            if ($next['start'] <= $prev['end']) {
                $problems[] = "Skor level {$prev['level']} dan level {$next['level']} memiliki rentang yang tumpang tindih.";
            }
        }

        return $problems;
    }

    /**
     * Pastikan semua nilai yang mungkin punya skor.
     * Domain: boolean = {0, 1}; lainnya = 0 sampai tak hingga.
     * Panggil setelah overlaps() kosong.
     *
     * @return list<string>
     */
    public function gaps(array $rules, IndicatorRule $rule): array
    {
        $intervals = $this->intervals($rules);
        usort($intervals, fn (array $a, array $b) => $a['start'] <=> $b['start']);

        $merged = [];

        foreach ($intervals as $interval) {
            $last = array_key_last($merged);

            if ($last !== null && $interval['start'] <= $this->after($merged[$last]['end'])) {
                $merged[$last]['end'] = max($merged[$last]['end'], $interval['end']);
            } else {
                $merged[] = ['start' => $interval['start'], 'end' => $interval['end']];
            }
        }

        $required = $rule === IndicatorRule::Boolean
            ? [[0, 0], [self::SCALE, self::SCALE]]
            : [[0, self::POS_INF]];

        $problems = [];

        foreach ($required as [$from, $to]) {
            $missing = $this->firstUncovered($from, $to, $merged);

            if ($missing === null) {
                continue;
            }

            $problems[] = $rule === IndicatorRule::Boolean
                ? 'Nilai 0 (tidak) dan 1 (ya) masing-masing harus punya aturan skor.'
                : 'Ada nilai yang belum punya skor, mulai dari '.$this->format($missing).'. Rentang harus bersambung tanpa celah sampai tak hingga.';

            break;
        }

        return $problems;
    }

    /** Titik pertama dalam [from, to] yang tidak tercakup, atau null jika semuanya tercakup. */
    private function firstUncovered(int $from, int $to, array $merged): ?int
    {
        $point = $from;

        foreach ($merged as $interval) {
            if ($interval['end'] < $point) {
                continue;
            }

            if ($interval['start'] > $point) {
                break;
            }

            if ($interval['end'] >= $to) {
                return null;
            }

            $point = $interval['end'] + 1;
        }

        return $point;
    }

    /** @return list<array{level: int, start: int, end: int}> */
    private function intervals(array $rules): array
    {
        return array_map(function (array $rule): array {
            $operator = ScoreOperator::from($rule['operator']);
            $v1 = $this->scale($rule['value_1']);
            $v2 = isset($rule['value_2']) && $rule['value_2'] !== '' ? $this->scale($rule['value_2']) : null;

            [$start, $end] = match ($operator) {
                ScoreOperator::Equal => [$v1, $v1],
                ScoreOperator::GreaterOrEqual => [$v1, self::POS_INF],
                ScoreOperator::Greater => [$v1 + 1, self::POS_INF],
                ScoreOperator::LessOrEqual => [self::NEG_INF, $v1],
                ScoreOperator::Less => [self::NEG_INF, $v1 - 1],
                ScoreOperator::Between => [$v1, $v2 ?? $v1],
            };

            return ['level' => (int) $rule['score_level'], 'start' => $start, 'end' => $end];
        }, array_values($rules));
    }

    private function after(int $end): int
    {
        return $end === self::POS_INF ? self::POS_INF : $end + 1;
    }

    private function scale(mixed $value): int
    {
        return (int) round(((float) $value) * self::SCALE);
    }

    private function format(int $scaled): string
    {
        return rtrim(rtrim(number_format($scaled / self::SCALE, 3, '.', ''), '0'), '.');
    }
}
