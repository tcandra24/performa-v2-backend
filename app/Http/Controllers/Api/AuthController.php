<?php

namespace App\Http\Controllers\Api;

use App\Services\AuditLogger;
use App\Http\Controllers\Controller;
use App\Http\Resources\Setting\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\Concerns\RespondsWithEnvelope;

class AuthController extends Controller
{
    use RespondsWithEnvelope;

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:255'], // email atau NIK karyawan
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string'],
        ]);

        $login = trim($data['login']);

        // ada "@" berarti email; selain itu NIK karyawan yang terhubung ke akun
        $user = str_contains($login, '@')
            ? User::where('email', $login)->first()
            : User::whereHas('employee', fn ($query) => $query->where('nik', $login))->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            // isian hanya disimpan bila cocok dengan akun, supaya kata sandi yang salah ketik tidak tercatat
            AuditLogger::log('login_failed', $user, $user?->name ?? 'Akun tidak dikenal', logName: 'auth');

            throw ValidationException::withMessages([
                'login' => ['Email/NIK atau password salah.'],
            ]);
        }

        // dicek setelah kata sandi benar, agar status akun tidak bisa ditebak orang lain
        if ($user->isBlocked()) {
            throw ValidationException::withMessages([
                'login' => ['Akun dinonaktifkan. Hubungi administrator.'],
            ]);
        }

        AuditLogger::log('login', $user, $user->name, causer: $user, logName: 'auth');

        $token = $user->createToken($data['device_name'] ?? 'web')->plainTextToken;

        return response()->json([
            ...$this->ok('Login berhasil.'),
            'token' => $token,
            'user' => new UserResource($user),
        ]);
    }

    public function me(Request $request): UserResource
    {
        return (new UserResource($request->user()))
            ->additional($this->ok('Detail pengguna berhasil diambil.'));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json($this->ok('Berhasil logout.'));
    }
}
