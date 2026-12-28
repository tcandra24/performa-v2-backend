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

    /** Panjang rantai replaces_indicator_id + 1. Induk yang sudah terhapus memutus rantai. */
    private function versionOf(Indicator $indicator): int
    {
        $version = 1;
        $parentId = $indicator->replaces_indicator_id;
        $seen = [$indicator->id => true];

        while ($parentId && ! isset($seen[$parentId])) {
            $parent = Indicator::query()->whereKey($parentId)->first(['id', 'replaces_indicator_id']);
            if (! $parent) {
                break;
            }
            $seen[$parentId] = true;
            $parentId = $parent->replaces_indicator_id;
            $version++;
        }

        return $version;
    }

    /** @return list<string> id semua versi dalam satu rantai replaces_indicator_id */
    private function chainIds(string $id): array
    {
        $ids = [];
        $queue = [$id];

        while ($queue) {
            $current = array_pop($queue);
            if (isset($ids[$current])) {
                continue;
            }

            $item = Indicator::query()->whereKey($current)->first(['id', 'replaces_indicator_id']);
            if (! $item) {
                continue;
            }
            $ids[$current] = true;

            if ($item->replaces_indicator_id) {
                $queue[] = $item->replaces_indicator_id;
            }
            array_push($queue, ...Indicator::query()->where('replaces_indicator_id', $current)->pluck('id')->all());
        }

        return array_keys($ids);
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
            'latest' => ['nullable', 'boolean'],
            'chain_of' => ['nullable', 'uuid'],
            'page' => ['nullable', 'integer', 'min:1'],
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
            ->when($request->filled('search'), function ($q) use ($request) {
                $like = '%'.$request->input('search').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)
                    ->orWhereHas('department', fn ($r) => $r->where('name', 'like', $like))
                    ->orWhereHas('position', fn ($r) => $r->where('name', 'like', $like)->orWhere('level', 'like', $like)));
            })
            // semua versi (lama dan baru) dari satu indikator
            ->when($request->filled('chain_of'), fn ($q) => $q->whereIn('id', $this->chainIds($request->input('chain_of'))))
            // hanya versi terbaru: belum digantikan indikator lain
            ->when($request->boolean('latest'), fn ($q) => $q->whereNotIn(
                'id',
                Indicator::query()->select('replaces_indicator_id')->whereNotNull('replaces_indicator_id')
            ))
            ->when($request->filled('is_active'), fn ($q) => $q->where('is_active', $request->boolean('is_active')))
            ->when($request->filled('is_lock'), fn ($q) => $q->where('is_lock', $request->boolean('is_lock')));

        $page = $query->orderBy('name')->paginate($request->integer('per_page', 15));

        // nomor versi dihitung di sini karena halaman hanya memuat sebagian indikator
        if ($request->boolean('latest')) {
            $page->getCollection()->each(fn (Indicator $item) => $item->setAttribute('version', $this->versionOf($item)));
        }

        return IndicatorResource::collection($page)->additional($this->ok('Daftar indikator berhasil diambil.'));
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
