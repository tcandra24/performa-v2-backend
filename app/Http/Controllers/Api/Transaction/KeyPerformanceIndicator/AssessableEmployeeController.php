<?php

namespace App\Http\Controllers\Api\Transaction\KeyPerformanceIndicator;

use App\Http\Controllers\Controller;
use App\Http\Resources\Transaction\KeyPerformanceIndicator\AssessableEmployeeResource;
use App\Models\Master\Employee;
use App\Services\Transaction\KeyPerformanceIndicator\AssessorAuthorizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

use App\Http\Controllers\Concerns\RespondsWithEnvelope;

class AssessableEmployeeController extends Controller
{
    use RespondsWithEnvelope;

    public function __construct(private readonly AssessorAuthorizationService $assessors)
    {
    }

    /** Daftar karyawan aktif yang boleh dinilai user yang sedang login. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'company_id' => ['nullable', 'uuid'],
            'branch_id' => ['nullable', 'uuid'],
            'department_id' => ['nullable', 'uuid'],
            'position_id' => ['nullable', 'uuid'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $access = $this->assessors->assessableMap($request->user());

        $query = Employee::query()
            ->with(['company', 'branch', 'department', 'position'])
            ->where('is_active', true)
            ->whereIn('id', array_keys($access));

        foreach (['company_id', 'branch_id', 'department_id', 'position_id'] as $column) {
            $query->when($request->filled($column), fn ($q) => $q->where($column, $request->input($column)));
        }

        $query->when(
            $request->filled('search'),
            fn ($q) => $q->where('name', 'like', '%'.$request->input('search').'%')
        );

        $page = $query->orderBy('name')->paginate($request->integer('per_page', 15));

        $page->getCollection()->each(
            fn (Employee $employee) => $employee->setAttribute('access', $access[$employee->id])
        );

        return AssessableEmployeeResource::collection($page)
            ->additional($this->ok('Daftar karyawan yang dapat dinilai berhasil diambil.'));
    }

    /** Cek satu karyawan: boleh dinilai atau tidak, dan kenapa. */
    public function show(Request $request, Employee $employee): JsonResponse
    {
        $access = $this->assessors->reason($request->user(), $employee);

        return response()->json([
            ...$this->ok('Hasil pemeriksaan hak menilai berhasil diambil.'),
            'data' => [
                'employee_id' => $employee->id,
                'can_assess' => $access !== null,
                'access' => $access,
            ],
        ]);
    }
}
