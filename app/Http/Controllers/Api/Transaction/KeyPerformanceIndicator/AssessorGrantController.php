<?php

namespace App\Http\Controllers\Api\Transaction\KeyPerformanceIndicator;

use App\Http\Controllers\Controller;
use App\Http\Requests\Transaction\KeyPerformanceIndicator\AssessorGrantRequest;
use App\Http\Resources\Transaction\KeyPerformanceIndicator\AssessorGrantResource;
use App\Models\Transaction\KeyPerformanceIndicator\AssessorGrant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use App\Http\Controllers\Concerns\RespondsWithEnvelope;

class AssessorGrantController extends Controller
{
    use RespondsWithEnvelope;

    private const RELATIONS = [
        'assessorEmployee.position',
        'assessorEmployee.department',
        'assessorNode.branch',
        'assessorNode.position',
        'assessorNode.department',
        'company',
        'branch',
        'department',
        'position',
    ];

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'company_id' => ['nullable', 'uuid'],
            'assessor_employee_id' => ['nullable', 'uuid'],
            'assessor_node_id' => ['nullable', 'uuid'],
            'is_active' => ['nullable', 'boolean'],
            'active_on' => ['nullable', 'date'], // hanya izin yang berlaku pada tanggal ini
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $query = AssessorGrant::query()->with(self::RELATIONS);

        foreach (['company_id', 'assessor_employee_id', 'assessor_node_id'] as $column) {
            $query->when($request->filled($column), fn ($q) => $q->where($column, $request->input($column)));
        }

        $query
            ->when($request->filled('search'), function ($q) use ($request) {
                $like = '%'.$request->input('search').'%';
                $q->where(fn ($w) => $w->whereHas('assessorEmployee', fn ($r) => $r->where('name', 'like', $like))
                    ->orWhereHas('assessorNode', fn ($r) => $r->where('name', 'like', $like)->orWhereHas('position', fn ($p) => $p->where('name', 'like', $like)))
                    ->orWhere('note', 'like', $like));
            })
            ->when($request->filled('is_active'), fn ($q) => $q->where('is_active', $request->boolean('is_active')))
            ->when($request->filled('active_on'), fn ($q) => $q->activeOn(Carbon::parse($request->input('active_on'))));

        return AssessorGrantResource::collection(
            $query->latest()->paginate($request->integer('per_page', 15))
        )->additional($this->ok('Daftar izin menilai berhasil diambil.'));
    }

    public function store(AssessorGrantRequest $request): JsonResponse
    {
        $grant = AssessorGrant::query()->create([
            ...$request->validated(),
            'created_by' => $request->user()->getKey(),
        ]);

        return (new AssessorGrantResource($grant->load(self::RELATIONS)))
            ->additional($this->ok('Izin menilai berhasil dibuat.'))
            ->response()
            ->setStatusCode(201);
    }

    public function show(AssessorGrant $assessorGrant): AssessorGrantResource
    {
        return (new AssessorGrantResource($assessorGrant->load(self::RELATIONS)))
            ->additional($this->ok('Izin menilai berhasil diambil.'));
    }

    /** Gunakan PUT dengan data lengkap (bukan PATCH parsial). */
    public function update(AssessorGrantRequest $request, AssessorGrant $assessorGrant): AssessorGrantResource
    {
        $assessorGrant->update($request->validated());

        return (new AssessorGrantResource($assessorGrant->load(self::RELATIONS)))
            ->additional($this->ok('Izin menilai berhasil diperbarui.'));
    }

    public function destroy(AssessorGrant $assessorGrant): JsonResponse
    {
        $assessorGrant->delete();

        return response()->json($this->ok('Izin menilai berhasil dihapus.'));
    }
}
