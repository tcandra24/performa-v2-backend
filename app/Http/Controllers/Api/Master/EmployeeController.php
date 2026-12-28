<?php

namespace App\Http\Controllers\Api\Master;

use App\Http\Controllers\Concerns\RespondsWithEnvelope;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreEmployeeRequest;
use App\Http\Requests\Master\UpdateEmployeeRequest;
use App\Http\Resources\Master\EmployeeResource;
use App\Models\Master\Employee;
use App\Models\Transaction\KeyPerformanceIndicator\Assessment;
use App\Services\Master\EmployeeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Enums\Master\EmploymentType;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EmployeeController extends Controller
{
    use RespondsWithEnvelope;

    private const RELATIONS = ['company', 'branch', 'department', 'position'];

    public function __construct(private readonly EmployeeService $employees)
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
            'employment_type' => ['nullable', Rule::enum(EmploymentType::class)],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $query = Employee::query()->with(self::RELATIONS)
            // untuk menandai karyawan yang sudah punya akun (pilihan di form pengguna)
            ->when($request->boolean('with_account'), fn ($q) => $q->with('user'));

        foreach (['company_id', 'branch_id', 'department_id', 'position_id'] as $column) {
            $query->when($request->filled($column), fn ($q) => $q->where($column, $request->input($column)));
        }

        $query
            ->when($request->filled('search'), function ($q) use ($request) {
                $like = '%'.$request->input('search').'%';

                // dibungkus agar OR tidak membatalkan filter lain
                $q->where(fn ($w) => $w->where('name', 'like', $like)
                    ->orWhere('nik', 'like', $like)
                    ->orWhereHas('position', fn ($r) => $r->where('name', 'like', $like)->orWhere('level', 'like', $like))
                    ->orWhereHas('department', fn ($r) => $r->where('name', 'like', $like)));
            })
            ->when($request->filled('employment_type'), fn ($q) => $q->where('employment_type', $request->input('employment_type')))
            ->when($request->filled('is_active'), fn ($q) => $q->where('is_active', $request->boolean('is_active')));

        // Resource dikembalikan langsung agar "links" dan "meta" paginasi ikut terkirim
        return EmployeeResource::collection(
            $query->orderBy('name')->paginate($request->integer('per_page', 15))
        )->additional($this->ok('Daftar karyawan berhasil diambil.'));
    }

    public function store(StoreEmployeeRequest $request): JsonResponse
    {
        $employee = $this->employees->register($request->validated());

        $employee->load([...self::RELATIONS, 'activePlacements.orgNode']);

        return (new EmployeeResource($employee))
            ->additional($this->ok('Karyawan berhasil dibuat.'))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Employee $employee): EmployeeResource
    {
        return (new EmployeeResource($employee->load([...self::RELATIONS, 'activePlacements.orgNode'])))
            ->additional($this->ok('Karyawan berhasil diambil.'));
    }

    public function update(UpdateEmployeeRequest $request, Employee $employee): EmployeeResource
    {
        abort_if(
            $request->user()->employee_id === $employee->id && ! $request->boolean('is_active', true),
            409,
            'Anda tidak bisa menonaktifkan data karyawan milik akun sendiri.'
        );

        $employee->update($request->validated());

        return (new EmployeeResource($employee->load(self::RELATIONS)))
            ->additional($this->ok('Karyawan berhasil diperbarui.'));
    }

    public function destroy(Employee $employee): JsonResponse
    {
        // Aturan bisnis dicek eksplisit supaya pesannya jelas. Constraint database tetap
        // menjadi pengaman terakhir (penanganan error pusat membalas 409).
        abort_if(
            Assessment::query()->where('employee_id', $employee->getKey())->exists(),
            409,
            'Karyawan sudah dipakai pada penilaian dan tidak bisa dihapus. Nonaktifkan saja.'
        );

        $employee->delete();

        return response()->json($this->ok('Karyawan berhasil dihapus.'));
    }
}
