<?php

namespace App\Http\Controllers\Api\Transaction\KeyPerformanceIndicator;

use App\Enums\KeyPerformanceIndicator\Status;
use App\Http\Controllers\Controller;
use App\Http\Resources\Transaction\KeyPerformanceIndicator\AssessmentResource;
use App\Models\Transaction\KeyPerformanceIndicator\Assessment;
use App\Services\Transaction\KeyPerformanceIndicator\AssessmentWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use App\Http\Controllers\Concerns\RespondsWithEnvelope;

class AssessmentWorkflowController extends Controller
{
    use RespondsWithEnvelope;

    public function __construct(private readonly AssessmentWorkflowService $workflow)
    {
    }

    /** Ajukan penilaian. Siapa pun yang berwenang menilai karyawan ini boleh mengajukan. */
    public function submit(Request $request, Assessment $assessment): AssessmentResource
    {
        Gate::authorize('assess', $assessment->employee);

        $assessment = $this->workflow->submit($request->user(), $assessment);

        return (new AssessmentResource($assessment->load(AssessmentController::DISPLAY)))
            ->additional($this->ok('Penilaian berhasil diajukan.'));
    }

    /** Setujui. Hanya approver yang sedang giliran (dicek di service). */
    public function approve(Request $request, Assessment $assessment): AssessmentResource
    {
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $assessment = $this->workflow->approve($request->user(), $assessment, $data['note'] ?? null);

        return (new AssessmentResource($assessment->load(AssessmentController::DISPLAY)))
            ->additional($this->ok('Penilaian berhasil disetujui.'));
    }

    /** Tolak. Catatan wajib diisi. */
    public function reject(Request $request, Assessment $assessment): AssessmentResource
    {
        $data = $request->validate([
            'note' => ['required', 'string', 'max:2000'],
        ]);

        $assessment = $this->workflow->reject($request->user(), $assessment, $data['note']);

        return (new AssessmentResource($assessment->load(AssessmentController::DISPLAY)))
            ->additional($this->ok('Penilaian berhasil ditolak.'));
    }

    /** Kotak masuk: penilaian yang sedang menunggu giliran user yang login. */
    public function pending(Request $request): AnonymousResourceCollection
    {
        $me = $request->user()->getKey();

        $assessments = Assessment::query()
            ->where('status', Status::Waiting->value)
            ->whereHas('approvals', fn ($q) => $q
                ->where('user_id', $me)
                ->where('status', Status::Waiting->value))
            ->with(['employee', 'indicator', 'company', 'branch', 'department', 'position', 'assessedBy', 'approvals.user'])
            ->orderBy('submitted_at')
            ->get()
            ->filter(function (Assessment $assessment) use ($me) {
                $next = $assessment->approvals
                    ->filter(fn ($approval) => $approval->revision === $assessment->revision
                        && $approval->status === Status::Waiting)
                    ->sortBy('level')
                    ->first();

                return $next?->user_id === $me;
            })
            ->values();

        return AssessmentResource::collection($assessments)
            ->additional($this->ok('Daftar penilaian yang menunggu persetujuan Anda berhasil diambil.'));
    }
}
