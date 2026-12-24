<?php

namespace App\Services\Master;

use App\Models\Master\Employee;
use App\Models\Master\EmployeePlacement;
use App\Models\Master\OrgNode;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EmployeeService
{
    /** Buat karyawan baru sekaligus penempatan primernya. */
    public function register(array $data): Employee
    {
        return DB::transaction(function () use ($data) {
            $node = OrgNode::query()->findOrFail($data['org_node_id']);

            $start = $this->startDate($data);
            $isActive = $data['is_active'] ?? true;

            if ($start->isFuture() && $isActive) {
                throw ValidationException::withMessages([
                    'start_date' => [
                        'Karyawan dengan penempatan awal di masa depan harus dibuat nonaktif terlebih dahulu.',
                    ],
                ]);
            }

            $employee = Employee::query()->create([
                'name' => $data['name'],
                'nik' => $data['nik'] ?? null,
                'email' => $data['email'] ?? null,
                'employment_type' => $data['employment_type'] ?? null,
                'is_active' => $isActive,
                ...$this->orgColumns($node),
            ]);

            $employee->placements()->create([
                'org_node_id' => $node->getKey(),
                'is_primary' => true,
                'start_date' => $start->toDateString(),
            ]);

            return $employee;
        });
    }

    /** Tambah penempatan (mutasi/promosi untuk primer, rangkap jabatan untuk non-primer). */
    public function assign(Employee $employee, array $data): EmployeePlacement
    {
        return DB::transaction(function () use ($employee, $data) {
            // Kunci baris karyawan agar dua penempatan bersamaan tidak saling menimpa
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->getKey());

            $node = OrgNode::query()->findOrFail($data['org_node_id']);
            $start = $this->startDate($data);
            $isPrimary = (bool) ($data['is_primary'] ?? true);

            $this->ensureNotAlreadyPlaced($employee, $node, $start);

            if ($isPrimary) {
                $this->closeOverlappingPrimaries($employee, $start);
            }

            $placement = $employee->placements()->create([
                'org_node_id' => $node->getKey(),
                'is_primary' => $isPrimary,
                'start_date' => $start->toDateString(),
                'end_date' => $data['end_date'] ?? null,
            ]);

            $this->syncEmployeeColumns($employee);

            return $placement;
        });
    }

    /** Ubah tanggal mulai/selesai penempatan. */
    public function update(EmployeePlacement $placement, array $data): EmployeePlacement
    {
        return DB::transaction(function () use ($placement, $data) {
            $employee = Employee::query()
                ->lockForUpdate()
                ->findOrFail($placement->employee_id);

            $placement = $employee->placements()
                ->lockForUpdate()
                ->findOrFail($placement->getKey());

            try {
                $placement->update($data);
            } catch (QueryException $e) {
                // Membuka kembali penempatan primer padahal sudah ada primer aktif lain
                if ((string) $e->getCode() === '23000') {
                    throw ValidationException::withMessages([
                        'end_date' => ['Karyawan sudah memiliki penempatan primer aktif lain.'],
                    ]);
                }

                throw $e;
            }

            $this->syncEmployeeColumns($placement->employee);

            return $placement->refresh();
        });
    }

    public function remove(EmployeePlacement $placement): void
    {
        DB::transaction(function () use ($placement) {
            $employee = Employee::query()
                ->lockForUpdate()
                ->findOrFail($placement->employee_id);

            $placement = $employee->placements()
                ->lockForUpdate()
                ->findOrFail($placement->getKey());

            $placement->delete();

            $this->syncEmployeeColumns($employee);
        });
    }

    /**
     * Salin company/branch/department/position dari penempatan primer yang sedang
     * berlaku (atau yang terakhir) ke kolom master_employees.
     */
    public function syncEmployeeColumns(Employee $employee): void
    {
        DB::transaction(function () use ($employee) {
            $employee = Employee::query()
            ->lockForUpdate()
            ->findOrFail($employee->getKey());

            $placement = $employee->placements()
                ->where('is_primary', true)
                ->activeOn(Carbon::today())
                ->with('orgNode')
                ->orderByDesc('start_date')
                ->first();

            // Tidak mengambil penempatan masa depan atau historis.
            if (! $placement?->orgNode) {
                return;
            }

            $columns = $this->orgColumns($placement->orgNode);

            $employee->fill($columns);

            // Hindari UPDATE jika tidak ada perubahan organisasi.
            if ($employee->isDirty(array_keys($columns))) {
                $employee->save();
            }
        });
    }

    private function orgColumns(OrgNode $node): array
    {
        return [
            'company_id' => $node->company_id,
            'branch_id' => $node->branch_id,
            'department_id' => $node->department_id,
            'position_id' => $node->position_id,
        ];
    }

    private function startDate(array $data): Carbon
    {
        return isset($data['start_date'])
            ? Carbon::parse($data['start_date'])->startOfDay()
            : Carbon::today();
    }

    private function ensureNotAlreadyPlaced(Employee $employee, OrgNode $node, Carbon $start): void
    {
        $exists = $employee->placements()
            ->where('org_node_id', $node->getKey())
            ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $start->toDateString()))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'org_node_id' => ['Karyawan sudah ditempatkan pada node ini.'],
            ]);
        }
    }

    /** Tutup penempatan primer lama sehari sebelum penempatan baru dimulai. */
    private function closeOverlappingPrimaries(Employee $employee, Carbon $start): void
    {
        $employee->placements()
            ->where('is_primary', true)
            ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $start->toDateString()))
            ->get()
            ->each(function (EmployeePlacement $old) use ($start) {
                if ($old->start_date->greaterThanOrEqualTo($start)) {
                    throw ValidationException::withMessages([
                        'start_date' => [
                            'Tanggal mulai harus setelah tanggal mulai penempatan primer sebelumnya ('
                            .$old->start_date->toDateString().').',
                        ],
                    ]);
                }

                $old->update(['end_date' => $start->copy()->subDay()->toDateString()]);
            });
    }
}
