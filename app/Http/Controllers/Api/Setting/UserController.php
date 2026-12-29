<?php

namespace App\Http\Controllers\Api\Setting;

use App\Services\AuditLogger;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Controllers\Concerns\RespondsWithEnvelope;
use App\Http\Controllers\Concerns\ManageRoles;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use App\Http\Requests\Setting\StoreUserRequest;
use App\Http\Requests\Setting\UpdateUserRequest;
use App\Http\Resources\Setting\UserResource;
use App\Models\User;

class UserController extends Controller
{
    use RespondsWithEnvelope, ManageRoles;

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role_id' => ['nullable', 'uuid'],
            'without_role' => ['nullable', 'boolean'],
            'linked' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $query = User::query()
            ->with(['roles.permissions', 'permissions', 'employee.position', 'employee.department', 'employee.branch'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $like = '%'.$request->input('search').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->when($request->filled('role_id'), fn ($q) => $q->whereHas('roles', fn ($r) => $r->whereKey($request->input('role_id'))))
            ->when($request->boolean('without_role'), fn ($q) => $q->whereDoesntHave('roles'))
            ->when($request->filled('linked'), fn ($q) => $request->boolean('linked') ? $q->whereNotNull('employee_id') : $q->whereNull('employee_id'));

        return UserResource::collection(
            $query->orderBy('name')->paginate($request->integer('per_page', 15))
        )->additional($this->ok('Daftar pengguna berhasil diambil.'));
    }

    public function store(StoreUserRequest $request)
    {
        $data = Arr::except($request->validated(), ['roles', 'direct_permissions']);
        $query = User::query()->create($data);

        $this->assignRoles($query, $request->validated('roles', []));
        $query->syncPermissions($request->validated('direct_permissions', []));
        AuditLogger::log('updated', $query, "Akses {$query->name}", [], $this->accessOf($query));

        return (new UserResource($query))
            ->additional($this->ok('Pengguna berhasil dibuat.'))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateUserRequest $request, User $user)
    {
        $data = Arr::except($request->validated(), ['roles', 'direct_permissions']);

        // kata sandi kosong berarti tidak diubah
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $before = $this->accessOf($user);
        $user->update($data);

        if (isset($data['password'])) {
            AuditLogger::log('password_reset', $user, $user->name);
        }

        $this->syncRoles($user, $request->validated('roles'));

        if ($request->has('direct_permissions')) {
            $user->syncPermissions($request->validated('direct_permissions', []));
        }

        AuditLogger::log('updated', $user, "Akses {$user->name}", $before, $this->accessOf($user));

        return (new UserResource($user))
            ->additional($this->ok('Pengguna berhasil diperbarui.'));
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        abort_if($user->is($request->user()), 409, 'Anda tidak bisa menghapus akun sendiri.');

        // Jika user sudah tercatat pada penilaian, database menolak dan dijawab 409
        $user->delete();
        $user->tokens()->delete();

        return response()->json($this->ok('Pengguna berhasil dihapus.'));
    }

    /** Role dan izin langsung sebagai daftar nama, untuk dibandingkan di audit log */
    private function accessOf(User $user): array
    {
        return [
            'role' => $user->roles()->pluck('name')->sort()->values()->all(),
            'izin_langsung' => $user->permissions()->pluck('name')->sort()->values()->all(),
        ];
    }
}
