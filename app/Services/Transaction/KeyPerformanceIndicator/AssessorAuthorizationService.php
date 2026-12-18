<?php

namespace App\Services\Transaction\KeyPerformanceIndicator;

use App\Models\Master\Employee;
use App\Models\Master\EmployeePlacement;
use App\Models\Master\OrgNode;
use App\Models\Transaction\KeyPerformanceIndicator\AssessorGrant;
use App\Models\Transaction\KeyPerformanceIndicator\CompanySetting;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Menentukan siapa boleh menilai siapa (lapisan kedua, berdasarkan struktur organisasi).
 *
 * User boleh menilai karyawan X jika SALAH SATU terpenuhi, dan X bukan dirinya sendiri:
 *  1. Hierarki: user menduduki node yang berada 1 sampai N level di atas salah satu
 *     node aktif milik X (N = kpi_company_settings.assessor_levels_up, default 2).
 *  2. Grant: ada grant aktif atas nama user (atau node yang ia duduki) yang
 *     cakupannya cocok dengan penempatan aktif X.
 *
 * Node atasan yang kosong tetap dihitung sebagai satu level.
 */
class AssessorAuthorizationService
{
    /**
     * Semua karyawan yang boleh dinilai user, beserta alasannya. Kunci = id karyawan.
     *
     * @return array<string, array{via: string, hierarchy_level: int|null, grant_ids: list<string>}>
     */
    public function assessableMap(User $user, ?CarbonInterface $on = null): array
    {
        $me = $user->employee_id;

        // User yang tidak terhubung ke karyawan tidak bisa menilai siapa pun
        if ($me === null) {
            return [];
        }

        /** @var Collection<string, OrgNode> $nodes */
        $nodes = OrgNode::query()
            ->get(['id', 'parent_id', 'company_id', 'branch_id', 'department_id', 'position_id'])
            ->keyBy('id');

        $placements = EmployeePlacement::query()
            ->activeOn($on)
            ->get(['employee_id', 'org_node_id']);

        // Node yang sedang diduduki user (kunci array = id node)
        $myNodeIds = $placements->where('employee_id', $me)->pluck('org_node_id')->flip()->all();

        $levels = CompanySetting::query()->pluck('assessor_levels_up', 'company_id');

        $grants = AssessorGrant::query()
            ->activeOn($on)
            ->where(function ($query) use ($me, $myNodeIds) {
                $query->where('assessor_employee_id', $me);

                if ($myNodeIds !== []) {
                    $query->orWhereIn('assessor_node_id', array_keys($myNodeIds));
                }
            })
            ->get();

        $result = [];

        foreach ($placements as $placement) {
            $employeeId = $placement->employee_id;

            // Tidak boleh menilai diri sendiri
            if ($employeeId === $me) {
                continue;
            }

            $node = $nodes->get($placement->org_node_id);

            if ($node === null) {
                continue;
            }

            $maxLevels = (int) ($levels->get($node->company_id) ?? CompanySetting::DEFAULT_ASSESSOR_LEVELS_UP);
            $level = $this->hierarchyLevel($node, $nodes, $myNodeIds, $maxLevels);

            $grantIds = $grants
                ->filter(fn (AssessorGrant $grant) => $this->grantCovers($grant, $node))
                ->pluck('id')
                ->all();

            if ($level === null && $grantIds === []) {
                continue;
            }

            // Satu karyawan bisa punya beberapa penempatan aktif (rangkap jabatan): gabungkan
            $entry = $result[$employeeId] ?? ['hierarchy_level' => null, 'grant_ids' => []];

            if ($level !== null && ($entry['hierarchy_level'] === null || $level < $entry['hierarchy_level'])) {
                $entry['hierarchy_level'] = $level;
            }

            $entry['grant_ids'] = array_values(array_unique([...$entry['grant_ids'], ...$grantIds]));

            $result[$employeeId] = $entry;
        }

        foreach ($result as $employeeId => $entry) {
            $result[$employeeId]['via'] = match (true) {
                $entry['hierarchy_level'] !== null && $entry['grant_ids'] !== [] => 'both',
                $entry['hierarchy_level'] !== null => 'hierarchy',
                default => 'grant',
            };
        }

        return $result;
    }

    /** Alasan user boleh menilai karyawan ini, atau null jika tidak berwenang. */
    public function reason(User $user, Employee|string $target, ?CarbonInterface $on = null): ?array
    {
        $employeeId = $target instanceof Employee ? $target->getKey() : $target;

        return $this->assessableMap($user, $on)[$employeeId] ?? null;
    }

    public function canAssess(User $user, Employee|string $target, ?CarbonInterface $on = null): bool
    {
        return $this->reason($user, $target, $on) !== null;
    }

    /**
     * Naik dari node karyawan sampai $maxLevels level; kembalikan level pertama
     * yang node-nya diduduki user, atau null.
     *
     * @param  Collection<string, OrgNode>  $nodes
     * @param  array<string, int>  $myNodeIds
     */
    private function hierarchyLevel(OrgNode $node, Collection $nodes, array $myNodeIds, int $maxLevels): ?int
    {
        $cursor = $node;

        for ($depth = 1; $depth <= $maxLevels; $depth++) {
            $cursor = $cursor->parent_id !== null ? $nodes->get($cursor->parent_id) : null;

            if ($cursor === null) {
                return null;
            }

            if (isset($myNodeIds[$cursor->id])) {
                return $depth;
            }
        }

        return null;
    }

    /** Cakupan grant: company harus sama; branch/department/position null berarti semua. */
    private function grantCovers(AssessorGrant $grant, OrgNode $node): bool
    {
        return $grant->company_id === $node->company_id
            && ($grant->branch_id === null || $grant->branch_id === $node->branch_id)
            && ($grant->department_id === null || $grant->department_id === $node->department_id)
            && ($grant->position_id === null || $grant->position_id === $node->position_id);
    }
}
