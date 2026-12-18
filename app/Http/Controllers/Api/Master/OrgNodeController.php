<?php

namespace App\Http\Controllers\Api\Master;

use App\Http\Controllers\Concerns\RespondsWithEnvelope;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreOrgNodeRequest;
use App\Http\Requests\Master\UpdateOrgNodeRequest;
use App\Http\Resources\Master\OrgNodeResource;
use App\Models\Master\OrgNode;
use App\Models\Transaction\KeyPerformanceIndicator\AssessorGrant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class OrgNodeController extends Controller
{
    use RespondsWithEnvelope;

    private const RELATIONS = ['company', 'branch', 'department', 'position'];

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'company_id' => ['nullable', 'uuid'],
            'branch_id' => ['nullable', 'uuid'],
            'department_id' => ['nullable', 'uuid'],
            'position_id' => ['nullable', 'uuid'],
            'parent_id' => ['nullable', 'string'], // uuid atau "root" (node puncak)
            'is_active' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $query = OrgNode::query()->with(self::RELATIONS)->withCount('children');

        foreach (['company_id', 'branch_id', 'department_id', 'position_id'] as $column) {
            $query->when($request->filled($column), fn ($q) => $q->where($column, $request->input($column)));
        }

        $parent = $request->input('parent_id');

        $query
            ->when($parent === 'root', fn ($q) => $q->whereNull('parent_id'))
            ->when($request->filled('parent_id') && $parent !== 'root', fn ($q) => $q->where('parent_id', $parent))
            ->when($request->filled('is_active'), fn ($q) => $q->where('is_active', $request->boolean('is_active')))
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$request->input('search').'%'));

        // Resource dikembalikan langsung agar "links" dan "meta" paginasi ikut terkirim
        return OrgNodeResource::collection(
            $query->orderBy('name')->orderBy('slot')->paginate($request->integer('per_page', 15))
        )->additional($this->ok('Daftar node struktur berhasil diambil.'));
    }

    /** Pohon struktur satu company, lengkap dengan karyawan yang menempati tiap node. */
    public function tree(Request $request): JsonResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'uuid', Rule::exists('master_companies', 'id')],
            'include_inactive' => ['nullable', 'boolean'],
        ]);

        $nodes = OrgNode::query()
            ->where('company_id', $data['company_id'])
            ->when(! $request->boolean('include_inactive'), fn ($q) => $q->active())
            ->with(['branch:id,name', 'department:id,name', 'position:id,name', 'activePlacements.employee:id,name'])
            ->orderBy('slot')
            ->get();

        $known = $nodes->pluck('id')->flip();

        // Node yang atasannya tidak ikut dimuat (mis. nonaktif) diperlakukan sebagai puncak
        /** @var Collection<string, Collection<int, OrgNode>> $children */
        $children = $nodes->groupBy(
            fn (OrgNode $node) => $node->parent_id !== null && $known->has($node->parent_id)
                ? $node->parent_id
                : 'root'
        );

        $build = function (string $key, int $depth = 0) use (&$build, $children): array {
            if ($depth > 50) {
                return [];
            }

            return $children->get($key, collect())
                ->map(fn (OrgNode $node) => [
                    'id' => $node->id,
                    'name' => $node->name,
                    'slot' => $node->slot,
                    'is_active' => $node->is_active,
                    'branch' => $node->branch?->name,
                    'department' => $node->department?->name,
                    'position' => $node->position?->name,
                    'employees' => $node->activePlacements
                        ->map(fn ($placement) => [
                            'id' => $placement->employee_id,
                            'name' => $placement->employee?->name,
                            'is_primary' => $placement->is_primary,
                        ])
                        ->values(),
                    'children' => $build($node->id, $depth + 1),
                ])
                ->values()
                ->all();
        };

        return response()->json([
            ...$this->ok('Struktur organisasi berhasil diambil.'),
            'data' => $build('root'),
        ]);
    }

    public function show(OrgNode $orgNode): OrgNodeResource
    {
        return (new OrgNodeResource(
            $orgNode->load([...self::RELATIONS, 'activePlacements.employee'])->loadCount('children')
        ))->additional($this->ok('Node struktur berhasil diambil.'));
    }

    public function store(StoreOrgNodeRequest $request): JsonResponse
    {
        $node = $this->translatingModelRules(
            fn () => OrgNode::query()->create($request->validated())
        );

        return (new OrgNodeResource($node->load(self::RELATIONS)))
            ->additional($this->ok('Node struktur berhasil dibuat.'))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateOrgNodeRequest $request, OrgNode $orgNode): OrgNodeResource
    {
        $this->translatingModelRules(fn () => $orgNode->update($request->validated()));

        return (new OrgNodeResource($orgNode->load(self::RELATIONS)->loadCount('children')))
            ->additional($this->ok('Node struktur berhasil diperbarui.'));
    }

    public function destroy(OrgNode $orgNode): JsonResponse
    {
        // Aturan bisnis dicek eksplisit supaya pesannya jelas. Constraint database tetap
        // menjadi pengaman terakhir (penanganan error pusat membalas 409).
        abort_if(
            $orgNode->children()->exists(),
            409,
            'Node masih memiliki bawahan. Pindahkan atau hapus bawahannya dulu.'
        );

        abort_if(
            $orgNode->placements()->exists(),
            409,
            'Node punya riwayat penempatan karyawan dan tidak bisa dihapus. Nonaktifkan saja.'
        );

        abort_if(
            AssessorGrant::query()->where('assessor_node_id', $orgNode->getKey())->exists(),
            409,
            'Node masih dipakai sebagai penerima izin menilai (grant). Hapus grant-nya dulu.'
        );

        $orgNode->delete();

        return response()->json($this->ok('Node struktur berhasil dihapus.'));
    }

    /**
     * Aturan di model (atasan harus satu company, tidak boleh membentuk siklus) dilempar
     * sebagai InvalidArgumentException. Di sini diterjemahkan menjadi error validasi
     * pada kolom parent_id (422), satu-satunya penangkapan exception di controller ini.
     */
    private function translatingModelRules(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['parent_id' => [$e->getMessage()]]);
        }
    }
}
