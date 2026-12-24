<?php

namespace App\Http\Controllers\Api\Setting;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Concerns\RespondsWithEnvelope;
use App\Http\Resources\Setting\PermissionResource;
use App\Http\Controllers\Controller;
use App\Http\Requests\Setting\StorePermissionRequest;
use App\Http\Requests\Setting\UpdatePermissionRequest;
use Illuminate\Http\Request;

use App\Models\Setting\Permission;

class PermissionController extends Controller
{
    use RespondsWithEnvelope;

    /** Izin yang dipakai untuk mengelola role & izin itu sendiri; menghapusnya akan mengunci admin */
    private const PROTECTED_PERMISSIONS = ['role.view', 'role.manage', 'permission.view', 'permission.manage'];

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Permission::query();

        return PermissionResource::collection(
            $query->orderBy('name')->paginate($request->integer('per_page', 15))
        )->additional($this->ok('Daftar ijin akses berhasil diambil.'));
    }

    public function store(StorePermissionRequest $request)
    {
        $query = Permission::query()->create($request->validated());

        return (new PermissionResource($query))
            ->additional($this->ok('Ijin akses berhasil dibuat.'))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdatePermissionRequest $request, Permission $permission)
    {
        abort_if(
            in_array($permission->name, self::PROTECTED_PERMISSIONS, true) && $request->validated('name') !== $permission->name,
            409,
            'Izin bawaan sistem tidak bisa diganti namanya.'
        );

        $permission->update($request->validated());

        return (new PermissionResource($permission))
            ->additional($this->ok('Ijin akses berhasil diperbarui.'));
    }

    public function destroy(Permission $permission): JsonResponse
    {
        abort_if(in_array($permission->name, self::PROTECTED_PERMISSIONS, true), 409, 'Izin bawaan sistem tidak bisa dihapus.');

        $permission->delete();

        return response()->json($this->ok('Ijin akses berhasil dihapus.'));
    }
}
