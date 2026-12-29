<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Selama masih memakai kata sandi sementara, hanya boleh mengganti kata sandi atau keluar. */
class EnsurePasswordChanged
{
    private const ALLOWED = ['api/v1/auth/me', 'api/v1/auth/logout', 'api/v1/auth/password'];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->must_change_password && ! $request->is(...self::ALLOWED)) {
            return response()->json([
                'success' => false,
                'message' => 'Ganti kata sandi sementara Anda terlebih dahulu.',
            ], 403);
        }

        return $next($request);
    }
}
