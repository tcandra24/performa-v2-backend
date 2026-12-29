<?php

namespace App\Http\Controllers\Api\Setting;

use App\Services\AuditLogger;
use App\Http\Controllers\Concerns\RespondsWithEnvelope;
use App\Http\Controllers\Controller;
use App\Http\Requests\Setting\StoreRoleRequest;
use App\Http\Requests\Setting\UpdateRoleRequest;
use App\Http\Resources\Setting\RoleResource;
use App\Models\Setting\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class RoleController extends Controller
{
    use RespondsWithEnvelope;

    /** Role bawaan dan izin yang wajib dimilikinya agar admin tidak terkunci */
    private const PROTECTED_ROLE = 'admin';

    private const REQUIRED_PERMISSIONS = ['role.view', 'role.manage'];

    public function index(Request $request): AnonymousResourceCollection
    {
        $page = Role::query()->with(['permissions'])->orderBy('name')->paginate($request->integer('per_page', 15));

        // jumlah pengguna + 3 nama untuk avatar, tanpa mengirim seluruh daftar pengguna
        $pivot = config('permission.table_names.model_has_roles');
        $page->getCollection()->each(function (Role $role) use ($pivot) {
            $users = User::query()->whereIn('id', DB::table($pivot)->select('model_id')->where('role_id', $role->id));
            $role->setAttribute('users_count', (clone $users)->count());
            $role->setAttribute('users_preview', $users->orderBy('name')->limit(3)->get(['id', 'name'])->map->only(['id', 'name'])->all());
        });

        return RoleResource::collection($page)->additional($this->ok('Daftar peran berhasil diambil.'));
    }

    public function store(StoreRoleRequest $request)
    {
        $role = DB::transaction(function () use ($request) {
            $role = Role::query()->create(Arr::except($request->validated(), ['permissions']));
            $role->syncPermissions($request->validated('permissions', []));
            AuditLogger::log('updated', $role, "Izin role {$role->name}", [], ['izin' => $request->validated('permissions', [])]);

            return $role;
        });

        return (new RoleResource($role->load('permissions')))
            ->additional($this->ok('Peran berhasil dibuat.'))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateRoleRequest $request, Role $role)
    {
        $data = $request->validated();

        if ($role->name === self::PROTECTED_ROLE) {
            abort_if($data['name'] !== $role->name, 409, 'Role admin tidak bisa diganti namanya.');
            abort_if(
                isset($data['permissions']) && array_diff(self::REQUIRED_PERMISSIONS, $data['permissions']),
                409,
                'Role admin wajib memiliki izin role.view dan role.manage.'
            );
        }

        DB::transaction(function () use ($role, $data) {
            $role->update(Arr::except($data, ['permissions']));

            if (array_key_exists('permissions', $data)) {
                $before = $role->permissions()->pluck('name')->sort()->values()->all();
                $role->syncPermissions($data['permissions']);
                AuditLogger::log('updated', $role, "Izin role {$role->name}", ['izin' => $before], ['izin' => collect($data['permissions'])->sort()->values()->all()]);
            }
        });

        return (new RoleResource($role->load('permissions')))
            ->additional($this->ok('Peran berhasil diperbarui.'));
    }

    public function destroy(Role $role): JsonResponse
    {
        abort_if($role->name === self::PROTECTED_ROLE, 409, 'Role admin tidak bisa dihapus.');
        abort_if(
            DB::table(config('permission.table_names.model_has_roles'))->where('role_id', $role->id)->exists(),
            409,
            'Role masih dipakai pengguna. Lepaskan role dari pengguna terlebih dahulu.'
        );

        $role->delete();

        return response()->json($this->ok('Peran berhasil dihapus.'));
    }
}
