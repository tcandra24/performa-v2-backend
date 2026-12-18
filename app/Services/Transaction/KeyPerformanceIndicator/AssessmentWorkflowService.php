<?php

namespace App\Services\Transaction\KeyPerformanceIndicator;

use App\Enums\KeyPerformanceIndicator\Status;
use App\Models\Transaction\KeyPerformanceIndicator\Assessment;
use App\Models\Transaction\KeyPerformanceIndicator\AssessmentApproval;
use App\Models\Transaction\KeyPerformanceIndicator\IndicatorApproval;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssessmentWorkflowService
{
    public function __construct(private readonly AssessmentService $assessments)
    {
    }

    /**
     * Ajukan penilaian (draft atau ditolak). Jalur approver disalin dari setting
     * company + branch pada saat ini; perubahan setting sesudahnya tidak memengaruhi
     * penilaian yang sudah diajukan. Hak menilai dicek di controller.
     */
    public function submit(User $user, Assessment $assessment): Assessment
    {
        return DB::transaction(function () use ($user, $assessment) {
            $assessment = Assessment::query()->lockForUpdate()->findOrFail($assessment->getKey());

            abort_unless(
                in_array($assessment->status, [Status::Draft, Status::Rejected], true),
                409,
                'Hanya penilaian berstatus draft atau ditolak yang bisa diajukan.'
            );

            $missing = $this->assessments->missingDetails($assessment);

            if ($missing !== []) {
                throw ValidationException::withMessages([
                    'details' => array_map(fn (string $name) => "Detail belum diisi: {$name}", $missing),
                ]);
            }

            $settings = IndicatorApproval::query()
                ->where('company_id', $assessment->company_id)
                ->where('branch_id', $assessment->branch_id)
                ->orderBy('level')
                ->get();

            if ($settings->isEmpty()) {
                throw ValidationException::withMessages([
                    'approval' => ['Setting approver untuk company dan cabang karyawan ini belum ada.'],
                ]);
            }

            // Approver tidak boleh karyawan yang dinilai sendiri, jika tidak penilaian akan macet
            $selfApprover = User::query()
                ->whereIn('id', $settings->pluck('user_id'))
                ->where('employee_id', $assessment->employee_id)
                ->exists();

            if ($selfApprover) {
                throw ValidationException::withMessages([
                    'approval' => ['Salah satu approver adalah karyawan yang dinilai. Ubah setting approver dulu.'],
                ]);
            }

            // Pengajuan ulang setelah ditolak = revisi baru dengan jalur approval baru
            $revision = $assessment->status === Status::Rejected
                ? $assessment->revision + 1
                : $assessment->revision;

            foreach ($settings as $setting) {
                AssessmentApproval::query()->create([
                    'assessment_id' => $assessment->getKey(),
                    'revision' => $revision,
                    'level' => $setting->level,
                    'user_id' => $setting->user_id,
                    'status' => Status::Waiting,
                    'branch_id' => $assessment->branch_id,
                    'company_id' => $assessment->company_id,
                ]);
            }

            $assessment->update([
                'status' => Status::Waiting,
                'revision' => $revision,
                'submitted_at' => now(),
                'approved_at' => null,
                'updated_by' => $user->getKey(),
            ]);

            return $assessment;
        });
    }

    /** Setujui di level yang sedang giliran. Level terakhir yang setuju menyetujui penilaian. */
    public function approve(User $user, Assessment $assessment, ?string $note): Assessment
    {
        return DB::transaction(function () use ($user, $assessment, $note) {
            [$assessment, $approval] = $this->lockTurn($user, $assessment);

            $approval->update([
                'status' => Status::Approved,
                'note' => $note,
                'acted_at' => now(),
            ]);

            $stillWaiting = AssessmentApproval::query()
                ->where('assessment_id', $assessment->getKey())
                ->where('revision', $assessment->revision)
                ->where('status', Status::Waiting->value)
                ->exists();

            if (! $stillWaiting) {
                $assessment->update([
                    'status' => Status::Approved,
                    'approved_at' => now(),
                ]);
            }

            return $assessment;
        });
    }

    /** Tolak di level yang sedang giliran. Penilai lalu merevisi dan mengajukan ulang. */
    public function reject(User $user, Assessment $assessment, string $note): Assessment
    {
        return DB::transaction(function () use ($user, $assessment, $note) {
            [$assessment, $approval] = $this->lockTurn($user, $assessment);

            $approval->update([
                'status' => Status::Rejected,
                'note' => $note,
                'acted_at' => now(),
            ]);

            // Level di atasnya belum bertindak dan tidak relevan lagi: hapus agar
            // riwayat hanya berisi tindakan nyata
            AssessmentApproval::query()
                ->where('assessment_id', $assessment->getKey())
                ->where('revision', $assessment->revision)
                ->where('status', Status::Waiting->value)
                ->delete();

            $assessment->update([
                'status' => Status::Rejected,
                'approved_at' => null,
            ]);

            return $assessment;
        });
    }

    /**
     * Kunci penilaian dan pastikan sekarang giliran user ini.
     *
     * @return array{0: Assessment, 1: AssessmentApproval}
     */
    private function lockTurn(User $user, Assessment $assessment): array
    {
        $assessment = Assessment::query()->lockForUpdate()->findOrFail($assessment->getKey());

        abort_unless(
            $assessment->status === Status::Waiting,
            409,
            'Penilaian tidak sedang menunggu persetujuan.'
        );

        $approval = $assessment->nextApproval();

        abort_if($approval === null, 409, 'Tidak ada approval yang menunggu pada penilaian ini.');

        abort_unless(
            $approval->user_id === $user->getKey(),
            403,
            'Bukan giliran Anda untuk memproses penilaian ini.'
        );

        abort_if(
            $user->employee_id !== null && $user->employee_id === $assessment->employee_id,
            403,
            'Anda tidak boleh memproses penilaian untuk diri sendiri.'
        );

        return [$assessment, $approval];
    }
}
