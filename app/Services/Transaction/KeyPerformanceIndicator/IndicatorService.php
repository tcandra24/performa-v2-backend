<?php

namespace App\Services\Transaction\KeyPerformanceIndicator;

use App\Models\Master\Branch;
use App\Models\Master\Company;
use App\Services\AuditLogger;
use App\Enums\KeyPerformanceIndicator\ScoreOperator;
use App\Models\Transaction\KeyPerformanceIndicator\Indicator;
use App\Models\Transaction\KeyPerformanceIndicator\IndicatorApproval;
use App\Models\Transaction\KeyPerformanceIndicator\IndicatorDetail;
use App\Models\Transaction\KeyPerformanceIndicator\IndicatorDetailScore;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class IndicatorService
{
    public function __construct(private readonly ScoreRuleChecker $checker)
    {
    }

    /**
     * Indikator hanya boleh diubah jika: tidak terkunci, belum dipakai penilaian, dan tidak aktif.
     * (Model juga menjaga kunci, ini lapisan pertama agar pesannya jelas: 409.)
     */
    public function ensureEditable(Indicator $indicator): void
    {
        abort_if(
            $indicator->is_lock,
            409,
            'Indikator sudah terkunci karena dipakai pada penilaian. Buat versi baru lewat endpoint new-version.'
        );

        abort_if(
            $indicator->assessments()->exists(),
            409,
            'Indikator sudah dipakai pada penilaian. Buat versi baru lewat endpoint new-version.'
        );

        abort_if(
            $indicator->is_active,
            409,
            'Nonaktifkan indikator dulu sebelum mengubahnya.'
        );
    }

    /** Total bobot semua detail tidak boleh melebihi 100. */
    public function ensureWeightFits(Indicator $indicator, float $weight, ?IndicatorDetail $except = null): void
    {
        $others = (float) $indicator->details()
            ->when($except !== null, fn ($query) => $query->whereKeyNot($except->getKey()))
            ->sum('weight');

        if ($others + $weight > 100.0005) {
            $left = max(0, round(100 - $others, 3));

            throw ValidationException::withMessages([
                'weight' => ["Total bobot melebihi 100. Sisa bobot yang tersedia: {$left}."],
            ]);
        }
    }

    /**
     * Daftar masalah yang menghalangi indikator diaktifkan (kosong = siap).
     *
     * @return list<string>
     */
    public function problems(Indicator $indicator): array
    {
        $indicator->loadMissing('details.scores');

        $details = $indicator->details->sortBy('created_at')->values();

        if ($details->isEmpty()) {
            return ['Indikator belum memiliki detail.'];
        }

        $problems = [];

        $total = round((float) $details->sum(fn (IndicatorDetail $detail) => (float) $detail->weight), 3);

        if (abs($total - 100) > 0.0005) {
            $problems[] = "Total bobot harus 100 (saat ini {$total}).";
        }

        foreach ($details as $index => $detail) {
            $label = 'Detail '.($index + 1)
                .($detail->description ? ' ('.Str::limit($detail->description, 30).')' : '');

            $rules = $detail->scores
                ->map(fn (IndicatorDetailScore $score) => [
                    'score_level' => $score->score_level,
                    'operator' => $score->operator->value,
                    'value_1' => $score->value_1,
                    'value_2' => $score->value_2,
                ])
                ->all();

            if ($rules === []) {
                $problems[] = "{$label}: belum memiliki aturan skor.";

                continue;
            }

            $overlaps = $this->checker->overlaps($rules);

            foreach ($overlaps as $message) {
                $problems[] = "{$label}: {$message}";
            }

            if ($overlaps === []) {
                foreach ($this->checker->gaps($rules, $detail->rule) as $message) {
                    $problems[] = "{$label}: {$message}";
                }
            }
        }

        return $problems;
    }

    /** Aktifkan indikator jika lengkap. Versi yang digantikan otomatis dinonaktifkan. */
    public function activate(Indicator $indicator): Indicator
    {
        return DB::transaction(function () use ($indicator) {
            $indicator = Indicator::query()->lockForUpdate()->findOrFail($indicator->getKey());

            if ($indicator->is_active) {
                return $indicator;
            }

            $problems = $this->problems($indicator);

            if ($problems !== []) {
                throw ValidationException::withMessages(['indicator' => $problems]);
            }

            $others = Indicator::query()
                ->where('company_id', $indicator->company_id)
                ->where('branch_id', $indicator->branch_id)
                ->where('department_id', $indicator->department_id)
                ->where('position_id', $indicator->position_id)
                ->where('is_active', true)
                ->whereKeyNot($indicator->getKey())
                ->get();

            foreach ($others as $other) {
                if ($other->getKey() === $indicator->replaces_indicator_id) {
                    $other->update(['is_active' => false]);

                    continue;
                }

                throw ValidationException::withMessages([
                    'indicator' => [
                        "Sudah ada indikator aktif untuk kombinasi ini: \"{$other->name}\". "
                        .'Nonaktifkan dulu, atau buat indikator ini sebagai versi baru dari indikator tersebut.',
                    ],
                ]);
            }

            $indicator->update(['is_active' => true]);

            return $indicator;
        });
    }

    public function deactivate(Indicator $indicator): Indicator
    {
        if ($indicator->is_active) {
            $indicator->update(['is_active' => false]);
        }

        return $indicator;
    }

    /** Salin indikator (beserta detail dan skor) menjadi versi baru yang belum aktif. */
    public function newVersion(Indicator $source): Indicator
    {
        return DB::transaction(function () use ($source) {
            $source->load('details.scores');

            $copy = Indicator::query()->create([
                'name' => $source->name,
                'department_id' => $source->department_id,
                'position_id' => $source->position_id,
                'branch_id' => $source->branch_id,
                'company_id' => $source->company_id,
                'replaces_indicator_id' => $source->getKey(),
                'is_lock' => false,
                'is_active' => false,
            ]);

            foreach ($source->details as $detail) {
                $newDetail = $copy->details()->create($detail->only([
                    'name', 'unit_id', 'description', 'formula', 'target', 'weight', 'rule', 'direction', 'score_basis',
                ]));

                foreach ($detail->scores as $score) {
                    $newDetail->scores()->create(
                        $score->only(['score_level', 'operator', 'value_1', 'value_2', 'color'])
                    );
                }
            }

            return $copy->load('details.scores');
        });
    }

    /**
     * Ganti seluruh tabel skor satu detail sekaligus.
     * Tumpang tindih ditolak di sini; celah baru dicek saat aktivasi.
     *
     * @param  array<int, array<string, mixed>>  $scores
     */
    public function replaceScores(IndicatorDetail $detail, array $scores): IndicatorDetail
    {
        $this->ensureEditable($detail->indicator);

        $problems = $this->checker->overlaps($scores);

        if ($problems !== []) {
            throw ValidationException::withMessages(['scores' => $problems]);
        }

        return DB::transaction(function () use ($detail, $scores) {
            $snapshot = fn () => IndicatorDetailScore::query()->where('indicator_detail_id', $detail->getKey())
                ->orderByDesc('score_level')->get()
                ->map(fn ($s) => trim("Level {$s->score_level}: ".($s->operator instanceof \BackedEnum ? $s->operator->value : $s->operator)." {$s->value_1} {$s->value_2}"))
                ->all();
            $before = $snapshot();

            IndicatorDetailScore::query()->where('indicator_detail_id', $detail->getKey())->delete();

            foreach ($scores as $row) {
                $detail->scores()->create([
                    'score_level' => $row['score_level'],
                    'operator' => $row['operator'],
                    'value_1' => $row['value_1'],
                    'value_2' => $row['operator'] === ScoreOperator::Between->value ? $row['value_2'] : null,
                    'color' => $row['color'] ?? null,
                ]);
            }

            AuditLogger::log('updated', $detail, 'Aturan skor: '.$detail->auditLabel(), ['aturan_skor' => $before], ['aturan_skor' => $snapshot()]);

            return $detail->load('scores');
        });
    }

    /**
     * Ganti seluruh setting approver untuk satu company + branch.
     * Hanya berlaku untuk penilaian yang diajukan setelahnya.
     *
     * @param  array<int, array{level: int, user_id: string}>  $levels
     * @return Collection<int, IndicatorApproval>
     */
    public function syncApprovals(string $companyId, string $branchId, array $levels): Collection
    {
        return DB::transaction(function () use ($companyId, $branchId, $levels) {
            $snapshot = fn () => IndicatorApproval::query()->with('user:id,name')
                ->where('company_id', $companyId)->where('branch_id', $branchId)->orderBy('level')->get()
                ->map(fn ($a) => "Level {$a->level}: {$a->user?->name}")->all();
            $before = $snapshot();

            IndicatorApproval::query()
                ->where('company_id', $companyId)
                ->where('branch_id', $branchId)
                ->delete();

            foreach ($levels as $row) {
                IndicatorApproval::query()->create([
                    'company_id' => $companyId,
                    'branch_id' => $branchId,
                    'level' => $row['level'],
                    'user_id' => $row['user_id'],
                ]);
            }

            $label = 'Approver: '.Company::query()->whereKey($companyId)->value('name').' / '.Branch::query()->whereKey($branchId)->value('name');
            AuditLogger::log('updated', null, $label, ['approver' => $before], ['approver' => $snapshot()]);

            return IndicatorApproval::query()
                ->with('user:id,name,email')
                ->where('company_id', $companyId)
                ->where('branch_id', $branchId)
                ->orderBy('level')
                ->get();
        });
    }
}
