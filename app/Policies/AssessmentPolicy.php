<?php

namespace App\Policies;

use App\Models\Transaction\KeyPerformanceIndicator\Assessment;
use App\Models\User;
use App\Services\Transaction\KeyPerformanceIndicator\AssessorAuthorizationService;

class AssessmentPolicy
{
    public function __construct(private readonly AssessorAuthorizationService $assessors)
    {
    }

    /**
     * Boleh melihat penilaian: pemegang kpi.view, penilai yang berwenang atas
     * karyawannya, atau approver yang tercatat pada penilaian ini.
     */
    public function view(User $user, Assessment $assessment): bool
    {
        if ($user->can('kpi.view')) {
            return true;
        }

        if ($user->can('kpi.assess') && $this->assessors->canAssess($user, $assessment->employee_id)) {
            return true;
        }

        return $assessment->approvals()->where('user_id', $user->getKey())->exists();
    }
}
