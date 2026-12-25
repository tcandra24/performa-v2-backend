<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Memutus sesi yang masih hidup ketika karyawannya sudah dinonaktifkan. */
class EnsureEmployeeIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->isBlocked()) {
            $user->tokens()->delete();

            return response()->json([
                'success' => false,
                'message' => 'Akun dinonaktifkan. Hubungi administrator.',
            ], 401);
        }

        return $next($request);
    }
}
