<?php

namespace App\Http\Controllers\Api\Setting;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Concerns\RespondsWithEnvelope;
use App\Http\Resources\Setting\PermissionResource;
use App\Http\Controllers\Controller;
use App\Http\Requests\Setting\StoreRoleRequest;
use App\Http\Requests\Setting\UpdateRoleRequest;
use Illuminate\Http\Request;

use App\Models\Setting\Permission;

class PermissionController extends Controller
{
    use RespondsWithEnvelope;

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Permission::query();

        return PermissionResource::collection(
            $query->orderBy('name')->paginate($request->integer('per_page', 15))
        )->additional($this->ok('Daftar ijin akses berhasil diambil.'));
    }

    public function store(StoreRoleRequest $request)
    {
        $query = Permission::query()->create($request->validated());

        return (new PermissionResource($query))
            ->additional($this->ok('Ijin akses berhasil dibuat.'))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateRoleRequest $request, Permission $permission)
    {
        $permission->update($request->validated());

        return (new PermissionResource($permission))
            ->additional($this->ok('Ijin akses berhasil diperbarui.'));
    }

    public function destroy(Permission $permission): JsonResponse
    {
        $permission->delete();

        return response()->json($this->ok('Ijin akses berhasil dihapus.'));
    }
}
