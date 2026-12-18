<?php

namespace App\Http\Controllers\Api\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StorePlacementRequest;
use App\Http\Requests\Master\UpdatePlacementRequest;
use App\Http\Resources\Master\EmployeePlacementResource;
use App\Models\Master\Employee;
use App\Models\Master\EmployeePlacement;
use App\Services\Master\EmployeeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

use App\Http\Controllers\Concerns\RespondsWithEnvelope;

class EmployeePlacementController extends Controller
{
    use RespondsWithEnvelope;

    private const RELATIONS = ['orgNode.company', 'orgNode.branch', 'orgNode.department', 'orgNode.position'];

    public function __construct(private readonly EmployeeService $employees)
    {
    }

    /** Riwayat penempatan satu karyawan (terbaru dulu). */
    public function index(Employee $employee): AnonymousResourceCollection
    {
        $placements = $employee->placements()
            ->with(self::RELATIONS)
            ->orderByDesc('start_date')
            ->get();

        return EmployeePlacementResource::collection($placements)
            ->additional($this->ok('Riwayat penempatan karyawan berhasil diambil.'));
    }

    public function store(StorePlacementRequest $request, Employee $employee): JsonResponse
    {
        $placement = $this->employees->assign($employee, $request->validated());

        return (new EmployeePlacementResource($placement->load(self::RELATIONS)))
            ->additional($this->ok('Penempatan karyawan berhasil dibuat.'))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdatePlacementRequest $request, EmployeePlacement $placement): EmployeePlacementResource
    {
        $placement = $this->employees->update($placement, $request->validated());

        return (new EmployeePlacementResource($placement->load(self::RELATIONS)))
            ->additional($this->ok('Penempatan karyawan berhasil diperbarui.'));
    }

    public function destroy(EmployeePlacement $placement): JsonResponse
    {
        $this->employees->remove($placement);

        return response()->json($this->ok('Penempatan karyawan berhasil dihapus.'));
    }
}
