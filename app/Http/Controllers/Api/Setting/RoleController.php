<?php

namespace App\Http\Controllers\Api\Setting;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Concerns\RespondsWithEnvelope;
use App\Http\Resources\Setting\RoleResource;
use App\Http\Controllers\Controller;
use App\Http\Requests\Setting\StoreRoleRequest;
use App\Http\Requests\Setting\UpdateRoleRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

use App\Models\Setting\Role;

class RoleController extends Controller
{
    use RespondsWithEnvelope;

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Role::query()->with(['permissions']);

        return RoleResource::collection(
            $query->orderBy('name')->paginate($request->integer('per_page', 15))
        )->additional($this->ok('Daftar peran berhasil diambil.'));
    }

    public function store(StoreRoleRequest $request)
    {
        $data = Arr::except($request->validated(), ['permissions']);
        $query = Role::query()->create($data);

        $query->syncPermissions($request->permissions);

        return (new RoleResource($query))
            ->additional($this->ok('Peran berhasil dibuat.'))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateRoleRequest $request, Role $role)
    {
        $role->update($request->validated());

        return (new RoleResource($role))
            ->additional($this->ok('Peran berhasil diperbarui.'));
    }

    public function destroy(Role $role): JsonResponse
    {
        $role->delete();

        return response()->json($this->ok('Peran berhasil dihapus.'));
    }
}
