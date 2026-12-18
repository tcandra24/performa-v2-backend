<?php

namespace App\Http\Controllers\Api\Setting;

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
        $query = User::query()->with('employee');

        return UserResource::collection(
            $query->orderBy('name')->paginate($request->integer('per_page', 15))
        )->additional($this->ok('Daftar pengguna berhasil diambil.'));
    }

    public function store(StoreUserRequest $request)
    {
        $data = Arr::except($request->validated(), ['roles']);
        $query = User::query()->create($data);

        $this->assignRoles($query, $request->roles);

        return (new UserResource($query))
            ->additional($this->ok('Pengguna berhasil dibuat.'))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateUserRequest $request, User $user)
    {
        $data = Arr::except($request->validated(), ['roles']);
        $user->update($data);

        $this->syncRoles($user, $request->roles);

        return (new UserResource($user))
            ->additional($this->ok('Pengguna berhasil diperbarui.'));
    }

    public function destroy(User $user): JsonResponse
    {
        $user->delete();

        return response()->json($this->ok('Pengguna berhasil dihapus.'));
    }


}
