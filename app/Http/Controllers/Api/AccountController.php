<?php

namespace App\Http\Controllers\Api;

use App\Enums\KeyPerformanceIndicator\Status;
use App\Http\Controllers\Concerns\RespondsWithEnvelope;
use App\Http\Controllers\Controller;
use App\Models\Master\EmployeePlacement;
use App\Services\AuditLogger;
use App\Models\Transaction\KeyPerformanceIndicator\Assessment;
use App\Services\Transaction\KeyPerformanceIndicator\AssessorAuthorizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/** Data milik akun yang sedang login: profil, kata sandi, dan sesi. */
class AccountController extends Controller
{
    use RespondsWithEnvelope;

    public function profile(Request $request, AssessorAuthorizationService $assessors): JsonResponse
    {
        $user = $request->user()->load('roles.permissions');
        $employee = $user->employee?->load(['company', 'branch', 'department', 'position']);

        $placements = $employee
            ? $employee->activePlacements()
                ->with(['orgNode.branch', 'orgNode.department', 'orgNode.position'])
                ->orderByDesc('is_primary')
                ->orderBy('start_date')
                ->get()
            : collect();

        $primary = $placements->firstWhere('is_primary', true);

        // atasan langsung = pengisi node tepat di atas penempatan utama (bisa kosong)
        $parentId = $primary?->orgNode?->parent_id;
        $manager = $parentId
            ? EmployeePlacement::query()->activeOn()->where('org_node_id', $parentId)->with('employee.position')->first()?->employee
            : null;

        $access = $user->can('kpi.assess') ? collect($assessors->assessableMap($user)) : collect();
        $special = $access->where('via', 'grant')->count();

        $mine = fn (Status $status) => Assessment::query()
            ->whereHas('assessedBy', fn ($q) => $q->whereKey($user->getKey()))
            ->where('status', $status->value)
            ->count();

        return response()->json([
            ...$this->ok('Profil berhasil diambil.'),
            'data' => [
                'created_at' => $user->created_at,
                'email_verified_at' => $user->email_verified_at,
                'roles' => $user->roles->map(fn ($role) => [
                    'name' => $role->name,
                    'permissions' => $role->permissions->pluck('name'),
                ])->values(),
                'direct_permissions' => $user->getDirectPermissions()->pluck('name'),
                'employee' => $employee ? [
                    'nik' => $employee->nik,
                    'employment_type' => $employee->employment_type,
                    'position' => $employee->position?->name,
                    'department' => $employee->department?->name,
                    'branch' => $employee->branch?->name,
                    'company' => $employee->company?->name,
                    'start_date' => $primary?->start_date?->toDateString(),
                    'manager' => $manager ? ['name' => $manager->name, 'position' => $manager->position?->name] : null,
                    'concurrent' => $placements->where('is_primary', false)->map(fn ($p) => [
                        'id' => $p->id,
                        'title' => $p->orgNode?->name ?: $p->orgNode?->position?->name,
                        'department' => $p->orgNode?->department?->name,
                        'branch' => $p->orgNode?->branch?->name,
                    ])->values(),
                ] : null,
                'summary' => [
                    'assessable' => $access->count(),
                    'direct' => $access->count() - $special,
                    'special' => $special,
                    'draft' => $mine(Status::Draft),
                    'rejected' => $mine(Status::Rejected),
                ],
            ],
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', 'different:current_password', Password::min(8)->mixedCase()->numbers()],
        ], [
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.different' => 'Kata sandi baru harus berbeda dari yang lama.',
        ]);

        $user = $request->user();

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => ['Kata sandi saat ini salah.']]);
        }

        $user->update(['password' => $data['password'], 'must_change_password' => false]);
        AuditLogger::log('password_changed', $user, $user->name);

        // perangkat lain harus login ulang dengan kata sandi baru
        $user->tokens()->whereKeyNot($user->currentAccessToken()->getKey())->delete();

        return response()->json($this->ok('Kata sandi berhasil diubah.'));
    }

    public function sessions(Request $request): JsonResponse
    {
        $user = $request->user();
        $currentId = $user->currentAccessToken()->getKey();
        $lifetime = config('sanctum.expiration');

        $sessions = $user->tokens()
            ->when($lifetime, fn ($q) => $q->where('created_at', '>', now()->subMinutes((int) $lifetime)))
            ->orderByDesc('last_used_at')
            ->get()
            ->map(fn ($token) => [
                'id' => (string) $token->getKey(),
                'device' => $token->name,
                'created_at' => $token->created_at,
                'last_used_at' => $token->last_used_at,
                'is_current' => $token->getKey() === $currentId,
            ])
            ->values();

        return response()->json([...$this->ok('Daftar sesi berhasil diambil.'), 'data' => $sessions]);
    }

    public function destroyOtherSessions(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->tokens()->whereKeyNot($user->currentAccessToken()->getKey())->delete();

        return response()->json($this->ok('Berhasil keluar dari semua perangkat lain.'));
    }
}
