<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\Master\Branch;
use App\Models\Master\Company;
use App\Models\Master\Department;
use App\Models\Master\Employee;
use App\Models\Master\OrgNode;
use App\Models\Master\Position;
use App\Models\Master\Unit;
use App\Models\Transaction\KeyPerformanceIndicator\AssessorGrant;
use App\Models\Transaction\KeyPerformanceIndicator\CompanySetting;
use App\Models\User;
use App\Services\Master\EmployeeService;
use Illuminate\Database\Seeder;


class DemoDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $service = app(EmployeeService::class);

        // --- Master
        $company = Company::query()->firstOrCreate(['name' => 'PT Maju Jaya']);

        $pusat = Branch::query()->firstOrCreate(['name' => 'Pusat']);
        $surabaya = Branch::query()->firstOrCreate(['name' => 'Cabang Surabaya']);

        $manajemen = Department::query()->firstOrCreate(['name' => 'Manajemen']);
        $produksi = Department::query()->firstOrCreate(['name' => 'Produksi']);
        $hr = Department::query()->firstOrCreate(['name' => 'HR']);

        $posDirektur = Position::query()->updateOrCreate(['name' => 'Direktur Operasional'], ['level' => 'Direktur']);
        $posManager = Position::query()->updateOrCreate(['name' => 'Manager'], ['level' => 'Manager']);
        $posSupervisor = Position::query()->updateOrCreate(['name' => 'Supervisor'], ['level' => 'Supervisor']);
        $posStaf = Position::query()->updateOrCreate(['name' => 'Staf'], ['level' => 'Staf']);

        foreach ([['Persen', '%', 'percent'], ['Unit', 'unit', 'unit_direct'], ['Hari', 'hari', 'unit_inverse']] as [$name, $symbol, $type]) {
            Unit::query()->updateOrCreate(['name' => $name], ['symbol' => $symbol, 'type' => $type]);
        }

        // --- Node struktur
        $node = fn (Branch $branch, Department $dept, Position $position, ?OrgNode $parent, string $name) => OrgNode::query()
            ->firstOrCreate(
                [
                    'company_id' => $company->id,
                    'branch_id' => $branch->id,
                    'department_id' => $dept->id,
                    'position_id' => $position->id,
                    'slot' => 1,
                ],
                ['parent_id' => $parent?->id, 'name' => $name],
            );

        $nDirektur = $node($pusat, $manajemen, $posDirektur, null, 'Direktur Operasional');
        $nManager = $node($surabaya, $produksi, $posManager, $nDirektur, 'Manager Produksi');
        $nSupervisor = $node($surabaya, $produksi, $posSupervisor, $nManager, 'Supervisor Produksi');
        $nStaf = $node($surabaya, $produksi, $posStaf, $nSupervisor, 'Staf Produksi');
        $nHr = $node($pusat, $hr, $posStaf, $nDirektur, 'Staf HR');

        // --- Karyawan (lewat service agar penempatan dan kolom organisasi konsisten)
        $employee = function (string $name, OrgNode $node, string $nik, string $email) use ($service): Employee {
            $emp = Employee::query()->where('name', $name)->first()
                ?? $service->register([
                    'name' => $name,
                    'nik' => $nik,
                    'email' => $email,
                    'employment_type' => 'regular',
                    'org_node_id' => $node->id,
                    'start_date' => '2026-01-01',
                ]);

            // data lama (dibuat sebelum kolom nik/email ada) dilengkapi
            if ($emp->nik === null) {
                $emp->update(['nik' => $nik, 'email' => $email]);
            }

            return $emp;
        };

        $budi = $employee('Budi Direktur', $nDirektur, 'EMP-2026-001', 'budi@example.com');
        $siti = $employee('Siti Manager', $nManager, 'EMP-2026-002', 'siti@example.com');
        $andi = $employee('Andi Supervisor', $nSupervisor, 'EMP-2026-003', 'andi@example.com');
        $dewi = $employee('Dewi Staf', $nStaf, 'EMP-2026-004', 'dewi@example.com');
        $rina = $employee('Rina Staf', $nStaf, 'EMP-2026-005', 'rina@example.com'); // satu node bisa diduduki banyak karyawan
        $eko = $employee('Eko HR', $nHr, 'EMP-2026-006', 'eko@example.com');

        // --- User untuk tiap karyawan (password: "password")
        $accounts = [
            'budi@example.com' => $budi,
            'siti@example.com' => $siti,
            'andi@example.com' => $andi,
            'dewi@example.com' => $dewi,
            'rina@example.com' => $rina,
            'eko@example.com' => $eko,
        ];

        foreach ($accounts as $email => $emp) {
            $user = User::query()->where('email', $email)->first() ?? new User;

            $user->forceFill([
                'name' => $emp->name,
                'email' => $email,
                'password' => 'password',
                'employee_id' => $emp->id,
                'email_verified_at' => now(),
            ])->save();
        }

        // --- Grant & setting
        AssessorGrant::query()->firstOrCreate(
            [
                'assessor_employee_id' => $eko->id,
                'company_id' => $company->id,
                'branch_id' => $surabaya->id,
            ],
            ['note' => 'HR boleh menilai semua karyawan Cabang Surabaya'],
        );

        CompanySetting::query()->updateOrCreate(
            ['company_id' => $company->id],
            ['assessor_levels_up' => 2],
        );

        $this->command?->info('Data demo siap. Akun: budi/siti/andi/dewi/rina/eko@example.com (password: password).');
    }
}
