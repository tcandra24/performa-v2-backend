<?php

namespace App\Services\Transaction\KeyPerformanceIndicator;

use App\Enums\KeyPerformanceIndicator\Rule as IndicatorRule;
use App\Enums\KeyPerformanceIndicator\Status;
use App\Models\Master\Employee;
use App\Models\Transaction\KeyPerformanceIndicator\Assessment;
use App\Models\Transaction\KeyPerformanceIndicator\AssessmentDetail;
use App\Models\Transaction\KeyPerformanceIndicator\Indicator;
use App\Models\Transaction\KeyPerformanceIndicator\IndicatorDetail;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssessmentService
{
    public function __construct(private readonly ScoreCalculator $calculator)
    {
    }

    /**
     * Buat penilaian baru (status draft) untuk satu karyawan pada satu periode.
     * Indikator dipilih otomatis: indikator aktif yang cocok dengan company, branch,
     * department, dan position karyawan. Pemeriksaan hak menilai dilakukan di controller.
     *
     * @param  array<int, array{indicator_detail_id: string, value: mixed}>  $details
     */
    public function create(
        User $assessor,
        Employee $employee,
        int $month,
        int $year,
        ?string $note,
        array $details = [],
    ): Assessment {
        $this->ensurePeriodAllowed($month, $year);

        if (! $employee->is_active) {
            throw ValidationException::withMessages(['employee_id' => ['Karyawan tidak aktif.']]);
        }

        $exists = Assessment::query()
            ->where('employee_id', $employee->getKey())
            ->where('month', $month)
            ->where('year', $year)
            ->exists();

        abort_if($exists, 409, 'Penilaian untuk karyawan dan periode ini sudah ada.');

        $indicator = Indicator::query()
            ->where('company_id', $employee->company_id)
            ->where('branch_id', $employee->branch_id)
            ->where('department_id', $employee->department_id)
            ->where('position_id', $employee->position_id)
            ->where('is_active', true)
            ->first();

        if ($indicator === null) {
            throw ValidationException::withMessages([
                'employee_id' => ['Belum ada indikator aktif untuk company, cabang, departemen, dan posisi karyawan ini.'],
            ]);
        }

        return DB::transaction(function () use ($assessor, $employee, $indicator, $month, $year, $note, $details) {
            $indicator = Indicator::query()->lockForUpdate()->findOrFail($indicator->getKey());

            abort_unless($indicator->is_active, 409, 'Indikator baru saja dinonaktifkan. Coba lagi.');

            // Mulai sekarang indikator ini dipakai pada penilaian, jadi dikunci
            $indicator->lock();

            try {
                $assessment = Assessment::query()->create([
                    'indicator_id' => $indicator->getKey(),
                    'employee_id' => $employee->getKey(),
                    // Snapshot penempatan karyawan saat penilaian dibuat
                    'company_id' => $employee->company_id,
                    'branch_id' => $employee->branch_id,
                    'department_id' => $employee->department_id,
                    'position_id' => $employee->position_id,
                    'month' => $month,
                    'year' => $year,
                    'total' => 0,
                    'note' => $note,
                    'status' => Status::Draft,
                    'revision' => 1,
                    'assessed_by' => $assessor->getKey(),
                ]);
            } catch (QueryException $e) {
                abort_if((string) $e->getCode() === '23000', 409, 'Penilaian untuk karyawan dan periode ini sudah ada.');

                throw $e;
            }

            $this->saveDetails($assessment, $indicator, $details);

            return $assessment;
        });
    }

    /**
     * Ubah catatan dan/atau nilai detail. Hanya selama penilaian masih boleh diubah.
     *
     * @param  array{note?: string|null, details?: array<int, array{indicator_detail_id: string, value: mixed}>}  $data
     */
    public function update(User $user, Assessment $assessment, array $data): Assessment
    {
        return DB::transaction(function () use ($user, $assessment, $data) {
            $assessment = Assessment::query()->lockForUpdate()->findOrFail($assessment->getKey());

            abort_unless(
                $assessment->isEditable(),
                409,
                'Penilaian tidak bisa diubah karena sedang diproses atau sudah disetujui.'
            );

            if (array_key_exists('note', $data)) {
                $assessment->note = $data['note'];
            }

            $assessment->updated_by = $user->getKey();
            $assessment->save();

            if (! empty($data['details'])) {
                $this->saveDetails($assessment, $assessment->indicator, $data['details']);
            }

            // Penilaian yang sudah diajukan harus tetap terisi lengkap
            if ($assessment->status === Status::Waiting && $this->missingDetails($assessment) !== []) {
                throw ValidationException::withMessages([
                    'details' => ['Penilaian yang sudah diajukan harus tetap terisi lengkap.'],
                ]);
            }

            return $assessment;
        });
    }

    public function delete(Assessment $assessment): void
    {
        DB::transaction(function () use ($assessment) {
            $assessment = Assessment::query()->lockForUpdate()->findOrFail($assessment->getKey());

            abort_unless(
                $assessment->isEditable(),
                409,
                'Penilaian yang sedang diproses atau sudah disetujui tidak bisa dihapus.'
            );

            $assessment->delete();
        });
    }

    /**
     * Deskripsi detail indikator yang belum punya nilai pada penilaian ini.
     *
     * @return list<string>
     */
    public function missingDetails(Assessment $assessment): array
    {
        $filled = AssessmentDetail::query()
            ->where('assessment_id', $assessment->getKey())
            ->pluck('indicator_detail_id')
            ->all();

        return $assessment->indicator->details()
            ->whereNotIn('id', $filled)
            ->get()
            ->map(fn (IndicatorDetail $detail) => $detail->description ?: 'Detail '.$detail->getKey())
            ->values()
            ->all();
    }

    /**
     * Simpan nilai per detail beserta hasil hitungnya, lalu hitung ulang total.
     * value = null berarti hapus nilai detail itu.
     *
     * @param  array<int, array{indicator_detail_id: string, value?: mixed}>  $rows
     */
    private function saveDetails(Assessment $assessment, Indicator $indicator, array $rows): void
    {
        $indicator->loadMissing('details.scores');

        $details = $indicator->details->keyBy('id');

        foreach ($rows as $i => $row) {
            /** @var IndicatorDetail|null $detail */
            $detail = $details->get($row['indicator_detail_id']);

            if ($detail === null) {
                throw ValidationException::withMessages([
                    "details.$i.indicator_detail_id" => ['Detail ini bukan bagian dari indikator penilaian.'],
                ]);
            }

            $value = $row['value'] ?? null;

            if ($value === null) {
                AssessmentDetail::query()
                    ->where('assessment_id', $assessment->getKey())
                    ->where('indicator_detail_id', $detail->getKey())
                    ->delete();

                continue;
            }

            $this->validateValue($detail, $value, "details.$i.value");

            try {
                $result = $this->calculator->calculate($detail, (float) $value);
            } catch (ValidationException $e) {
                throw ValidationException::withMessages([
                    "details.$i.value" => $e->errors()['value'] ?? [$e->getMessage()],
                ]);
            }

            AssessmentDetail::query()->updateOrCreate(
                [
                    'assessment_id' => $assessment->getKey(),
                    'indicator_detail_id' => $detail->getKey(),
                ],
                [
                    'value' => $value,
                    // Snapshot aturan saat dinilai
                    'target' => $detail->target,
                    'weight' => $detail->weight,
                    'rule' => $detail->rule,
                    'direction' => $detail->direction,
                    'score_basis' => $detail->score_basis,
                    // Hasil hitung
                    'achievement' => $result['achievement'],
                    'score_level' => $result['score_level'],
                    'score_color' => $result['score_color'],
                    'weighted_score' => $result['weighted_score'],
                ],
            );
        }

        $total = (float) AssessmentDetail::query()
            ->where('assessment_id', $assessment->getKey())
            ->sum('weighted_score');

        $assessment->update(['total' => round($total, 3)]);
    }

    private function validateValue(IndicatorDetail $detail, mixed $value, string $field): void
    {
        $number = (float) $value;

        if ($detail->rule === IndicatorRule::Boolean && ! in_array($number, [0.0, 1.0], true)) {
            throw ValidationException::withMessages([
                $field => ['Nilai untuk rule boolean harus 0 (tidak) atau 1 (ya).'],
            ]);
        }

        if ($detail->rule === IndicatorRule::Percent && $number < 0) {
            throw ValidationException::withMessages([
                $field => ['Nilai persentase tidak boleh negatif.'],
            ]);
        }
    }

    private function ensurePeriodAllowed(int $month, int $year): void
    {
        $period = Carbon::create($year, $month, 1)->startOfDay();

        if ($period->gt(now()->startOfMonth())) {
            throw ValidationException::withMessages([
                'month' => ['Periode penilaian tidak boleh di masa depan.'],
            ]);
        }
    }
}
