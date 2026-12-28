<?php

namespace App\Http\Controllers\Api\Transaction\KeyPerformanceIndicator;

use App\Enums\KeyPerformanceIndicator\Status;
use App\Http\Controllers\Controller;
use App\Http\Requests\Transaction\KeyPerformanceIndicator\StoreAssessmentRequest;
use App\Http\Requests\Transaction\KeyPerformanceIndicator\UpdateAssessmentRequest;
use App\Http\Resources\Transaction\KeyPerformanceIndicator\AssessmentResource;
use App\Models\Master\Employee;
use App\Models\Transaction\KeyPerformanceIndicator\Assessment;
use App\Services\Transaction\KeyPerformanceIndicator\AssessmentService;
use App\Services\Transaction\KeyPerformanceIndicator\AssessorAuthorizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Concerns\RespondsWithEnvelope;

class AssessmentController extends Controller
{
    use RespondsWithEnvelope;

    /** Relasi yang dimuat untuk tampilan detail (juga dipakai AssessmentWorkflowController). */
    public const DISPLAY = [
        'employee',
        'company',
        'branch',
        'department',
        'position',
        'assessedBy',
        'updatedBy',
        'indicator.details.unit',
        // aturan skor dibutuhkan frontend untuk pratinjau nilai saat mengisi
        'indicator.details.scores',
        'details.indicatorDetail.unit',
        'approvals.user',
    ];

    public function __construct(
        private readonly AssessmentService $assessments,
        private readonly AssessorAuthorizationService $assessors,
    ) {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'status' => ['nullable', Rule::enum(Status::class)],
            'employee_id' => ['nullable', 'uuid'],
            'company_id' => ['nullable', 'uuid'],
            'branch_id' => ['nullable', 'uuid'],
            'department_id' => ['nullable', 'uuid'],
            'position_id' => ['nullable', 'uuid'],
            'search' => ['nullable', 'string', 'max:100'], // nama karyawan
            'per_page' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $user = $request->user();

        $query = Assessment::query()
            ->with(['employee', 'indicator', 'company', 'branch', 'department', 'position', 'assessedBy', 'approvals.user'])
            ->withCount('details');

        // Pemegang kpi.view melihat semua. Selain itu: penilaian karyawan yang berwenang
        // ia nilai, ditambah penilaian yang ia tercatat sebagai approver.
        if (! $user->can('kpi.view')) {
            $employeeIds = $user->can('kpi.assess')
                ? array_keys($this->assessors->assessableMap($user))
                : [];

            $query->where(function ($q) use ($employeeIds, $user) {
                $q->whereIn('employee_id', $employeeIds)
                    ->orWhereHas('approvals', fn ($a) => $a->where('user_id', $user->getKey()));
            });
        }

        foreach (['employee_id', 'company_id', 'branch_id', 'department_id', 'position_id'] as $column) {
            $query->when($request->filled($column), fn ($q) => $q->where($column, $request->input($column)));
        }

        $query
            ->when($request->filled('month'), fn ($q) => $q->where('month', $request->integer('month')))
            ->when($request->filled('year'), fn ($q) => $q->where('year', $request->integer('year')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $like = '%'.$request->input('search').'%';

                // dibungkus agar OR tidak melewati pembatasan hak akses di atas
                $q->where(fn ($w) => $w->whereHas('employee', fn ($e) => $e->where('name', 'like', $like))
                    ->orWhereHas('department', fn ($d) => $d->where('name', 'like', $like))
                    ->orWhereHas('assessedBy', fn ($u) => $u->where('name', 'like', $like)));
            });

        return AssessmentResource::collection(
            $query->orderByDesc('year')
                ->orderByDesc('month')
                ->orderByDesc('created_at')
                ->paginate($request->integer('per_page', 15))
        )->additional($this->ok('Daftar penilaian berhasil diambil.'));
    }

    public function store(StoreAssessmentRequest $request): JsonResponse
    {
        $employee = Employee::query()->findOrFail($request->validated('employee_id'));

        // Lapisan 2: berwenang atas karyawan ini menurut struktur organisasi (lapisan 1 ada di route)
        Gate::authorize('assess', $employee);

        $assessment = $this->assessments->create(
            $request->user(),
            $employee,
            (int) $request->validated('month'),
            (int) $request->validated('year'),
            $request->validated('note'),
            $request->validated('details', []),
        );

        return (new AssessmentResource($assessment->load(self::DISPLAY)))
            ->additional($this->ok('Penilaian berhasil dibuat.'))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Assessment $assessment): AssessmentResource
    {
        Gate::authorize('view', $assessment);

        return (new AssessmentResource($assessment->load(self::DISPLAY)))
            ->additional($this->ok('Detail penilaian berhasil diambil.'));
    }

    /** Gunakan PUT atau PATCH. Hanya kolom yang dikirim yang berubah. */
    public function update(UpdateAssessmentRequest $request, Assessment $assessment): AssessmentResource
    {
        Gate::authorize('assess', $assessment->employee);

        $assessment = $this->assessments->update($request->user(), $assessment, $request->validated());

        return (new AssessmentResource($assessment->load(self::DISPLAY)))
            ->additional($this->ok('Penilaian berhasil diperbarui.'));
    }

    public function destroy(Assessment $assessment): JsonResponse
    {
        Gate::authorize('assess', $assessment->employee);

        $this->assessments->delete($assessment);

        return response()->json($this->ok('Penilaian berhasil dihapus.'));
    }
}
