<?php

namespace App\Http\Controllers\Api\Transaction\KeyPerformanceIndicator;

use App\Http\Controllers\Controller;
use App\Http\Requests\Transaction\KeyPerformanceIndicator\StoreIndicatorRequest;
use App\Http\Requests\Transaction\KeyPerformanceIndicator\UpdateIndicatorRequest;
use App\Http\Resources\Transaction\KeyPerformanceIndicator\IndicatorResource;
use App\Models\Transaction\KeyPerformanceIndicator\Indicator;
use App\Services\Transaction\KeyPerformanceIndicator\IndicatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Controllers\Concerns\RespondsWithEnvelope;

class IndicatorController extends Controller
{
    use RespondsWithEnvelope;

    private const RELATIONS = ['company', 'branch', 'department', 'position'];

    public function __construct(private readonly IndicatorService $indicators)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'company_id' => ['nullable', 'uuid'],
            'branch_id' => ['nullable', 'uuid'],
            'department_id' => ['nullable', 'uuid'],
            'position_id' => ['nullable', 'uuid'],
            'is_active' => ['nullable', 'boolean'],
            'is_lock' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $query = Indicator::query()
            ->with(self::RELATIONS)
            ->withCount('details')
            ->withSum('details', 'weight');

        foreach (['company_id', 'branch_id', 'department_id', 'position_id'] as $column) {
            $query->when($request->filled($column), fn ($q) => $q->where($column, $request->input($column)));
        }

        $query
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$request->input('search').'%'))
            ->when($request->filled('is_active'), fn ($q) => $q->where('is_active', $request->boolean('is_active')))
            ->when($request->filled('is_lock'), fn ($q) => $q->where('is_lock', $request->boolean('is_lock')));

        return IndicatorResource::collection(
            $query->orderBy('name')->paginate($request->integer('per_page', 15))
        )->additional($this->ok('Daftar indikator berhasil diambil.'));
    }

    /** Indikator baru selalu nonaktif sampai lolos pemeriksaan di endpoint activate. */
    public function store(StoreIndicatorRequest $request): JsonResponse
    {
        $indicator = Indicator::query()->create([
            ...$request->validated(),
            'is_active' => false,
            'is_lock' => false,
        ]);

        return (new IndicatorResource($indicator->load(self::RELATIONS)))
            ->additional($this->ok('Indikator berhasil dibuat.'))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Indicator $indicator): IndicatorResource
    {
        return (new IndicatorResource(
            $indicator->load([...self::RELATIONS, 'details.unit', 'details.scores'])
        ))->additional($this->ok('Indikator berhasil diambil.'));
    }

    public function update(UpdateIndicatorRequest $request, Indicator $indicator): IndicatorResource
    {
        $this->indicators->ensureEditable($indicator);

        $indicator->update($request->validated());

        return (new IndicatorResource($indicator->load(self::RELATIONS)))
            ->additional($this->ok('Indikator berhasil diperbarui.'));
    }

    public function destroy(Indicator $indicator): JsonResponse
    {
        // Menolak (409) indikator yang aktif, terkunci, atau sudah dipakai penilaian
        $this->indicators->ensureEditable($indicator);

        $indicator->delete();

        return response()->json($this->ok('Indikator berhasil dihapus.'));
    }

    /** Hasil pemeriksaan kelengkapan tanpa mengubah apa pun. */
    public function validation(Indicator $indicator): JsonResponse
    {
        $problems = $this->indicators->problems($indicator);

        return response()->json([
            ...$this->ok('Hasil pemeriksaan kelengkapan berhasil diambil.'),
            'data' => [
                'is_ready' => $problems === [],
                'problems' => $problems,
            ],
        ]);
    }

    public function activate(Indicator $indicator): IndicatorResource
    {
        return (new IndicatorResource(
            $this->indicators->activate($indicator)->load(self::RELATIONS)
        ))->additional($this->ok('Indikator berhasil diaktifkan.'));
    }

    public function deactivate(Indicator $indicator): IndicatorResource
    {
        return (new IndicatorResource(
            $this->indicators->deactivate($indicator)->load(self::RELATIONS)
        ))->additional($this->ok('Indikator berhasil dinonaktifkan.'));
    }

    public function newVersion(Indicator $indicator): JsonResponse
    {
        $copy = $this->indicators->newVersion($indicator)->load([...self::RELATIONS, 'details.unit']);

        return (new IndicatorResource($copy))
            ->additional($this->ok('Indikator versi baru berhasil dibuat.'))
            ->response()
            ->setStatusCode(201);
    }
}
