<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
        ])->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $isApi = fn (Request $request): bool => $request->is('api/*') || $request->expectsJson();

        $exceptions->shouldRenderJsonWhen($isApi);

        // Bentuk seragam untuk SEMUA error API: { success: false, message, errors? }
        $fail = fn (string $message, int $status, array $extra = [], array $headers = []) => response()->json(
            ['success' => false, 'message' => $message, ...$extra],
            $status,
            $headers,
        );

        // Pesan untuk error HTTP: pesan buatan sendiri dipertahankan, pesan bawaan
        // framework (berbahasa Inggris) diganti default berbahasa Indonesia.
        $messageFor = function (HttpException $e): string {
            $status = $e->getStatusCode();

            if ($status >= 500) {
                return 'Terjadi kesalahan pada server.';
            }

            $message = trim($e->getMessage());

            $frameworkDefaults = [
                'This action is unauthorized.',
                'User does not have the right permissions.',
                'User is not logged in.',
                'Too Many Attempts.',
                Response::$statusTexts[$status] ?? '',
            ];

            if ($message !== '' && ! in_array($message, $frameworkDefaults, true)) {
                return $message;
            }

            return match ($status) {
                401 => 'Anda belum login atau sesi sudah berakhir.',
                403 => 'Anda tidak memiliki akses untuk tindakan ini.',
                404 => 'Data atau alamat yang diminta tidak ditemukan.',
                405 => 'Metode permintaan tidak diizinkan.',
                409 => 'Terjadi konflik dengan data yang ada.',
                419 => 'Sesi telah kedaluwarsa. Muat ulang lalu coba lagi.',
                429 => 'Terlalu banyak percobaan. Coba lagi beberapa saat lagi.',
                default => 'Permintaan tidak dapat diproses.',
            };
        };

        // 422: gagal validasi (dari FormRequest maupun dari service)
        $exceptions->render(function (ValidationException $e, Request $request) use ($isApi, $fail) {
            if (! $isApi($request)) {
                return null;
            }

            return $fail(
                collect($e->errors())->flatten()->first() ?? 'Data yang dikirim tidak valid.',
                $e->status,
                ['errors' => $e->errors()],
            );
        });

        // 401: belum login
        $exceptions->render(function (AuthenticationException $e, Request $request) use ($isApi, $fail) {
            if (! $isApi($request)) {
                return null;
            }

            return $fail('Anda belum login atau sesi sudah berakhir.', 401);
        });

        // Pelanggaran constraint database. Kode galat MySQL: 1451 = masih dirujuk tabel lain,
        // 1062 = duplikat, 1452 = rujukan tidak ada. Selain itu diteruskan sebagai 500.
        $exceptions->render(function (QueryException $e, Request $request) use ($isApi, $fail) {
            if (! $isApi($request)) {
                return null;
            }

            return match ((int) ($e->errorInfo[1] ?? 0)) {
                1451 => $fail('Data masih dipakai oleh data lain sehingga tidak bisa dihapus.', 409),
                1062 => $fail('Data yang sama sudah ada.', 409),
                1452 => $fail('Data yang dirujuk tidak ditemukan.', 422),
                default => null,
            };
        });

        // 404 (findOrFail menjadi NotFoundHttpException sebelum sampai ke sini)
        $exceptions->render(function (NotFoundHttpException $e, Request $request) use ($isApi, $fail) {
            if (! $isApi($request)) {
                return null;
            }

            return $fail(
                $e->getPrevious() instanceof ModelNotFoundException
                    ? 'Data yang diminta tidak ditemukan.'
                    : 'Alamat yang diminta tidak ditemukan.',
                404,
            );
        });

        // abort(403/409/...), izin Spatie, throttle, dan error HTTP lain: status aslinya dipertahankan
        $exceptions->render(function (HttpException $e, Request $request) use ($isApi, $fail, $messageFor) {
            if (! $isApi($request)) {
                return null;
            }

            return $fail($messageFor($e), $e->getStatusCode(), [], $e->getHeaders());
        });

        // 500: pesan umum, tanpa detail internal. Tetap tercatat di log karena pelaporan terpisah.
        // Saat APP_DEBUG=true dibiarkan memakai tampilan debug bawaan Laravel.
        $exceptions->render(function (Throwable $e, Request $request) use ($isApi, $fail) {
            if (! $isApi($request) || config('app.debug') || $e instanceof HttpResponseException) {
                return null;
            }

            return $fail('Terjadi kesalahan pada server. Silakan coba lagi atau hubungi administrator.', 500);
        });
    })->create();
