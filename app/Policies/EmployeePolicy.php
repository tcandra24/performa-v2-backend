<?php

namespace App\Policies;

use App\Models\Master\Employee;
use App\Models\User;
use App\Services\Transaction\KeyPerformanceIndicator\AssessorAuthorizationService;

class EmployeePolicy
{
    public function __construct(private readonly AssessorAuthorizationService $assessors)
    {
    }

    /** Boleh menilai karyawan ini: punya izin kpi.assess DAN berwenang menurut struktur organisasi. */
    public function assess(User $user, Employee $employee): bool
    {
        return $user->can('kpi.assess') && $this->assessors->canAssess($user, $employee);
    }

    /** Boleh melihat penilaian karyawan ini: pemegang kpi.view, atau penilai yang berwenang. */
    public function viewAssessments(User $user, Employee $employee): bool
    {
        return $user->can('kpi.view') || $this->assess($user, $employee);
    }
}
