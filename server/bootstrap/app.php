<?php

use App\Http\Middleware\EnsureAdminRole;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->statefulApi();
        $middleware->alias([
            'admin' => EnsureAdminRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Memaksa seluruh route /api/* selalu mengembalikan format JSON
        $exceptions->shouldRenderJsonWhen(function (Request $request, Throwable $e) {
            return $request->is('api/*') || $request->expectsJson();
        });

        // Penanganan TC-03: 404 Not Found (Kesalahan penulisan URL / Typo)
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'code' => 404,
                    'message' => '404 Not Found: Endpoint URL tidak ditemukan. Periksa kembali penulisan URL Anda.',
                ], 404);
            }
        });

        // Penanganan TC-04: 405 Method Not Allowed (HTTP Method salah, misal POST ke /api/v1/users)
        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'code' => 405,
                    'message' => '405 Method Not Allowed: HTTP Method '.$request->method().' tidak diizinkan pada endpoint ini.',
                ], 405);
            }
        });

        $exceptions->render(function (Throwable $e, Request $request) {
            if ($e instanceof ValidationException || $e instanceof AuthenticationException) {
                return null;
            }

            $status = $e instanceof AuthorizationException
                ? 403
                : ($e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500);

            if ($request->is('api/*')) {
                if ($status < 500) {
                    return null;
                }

                return response()->json([
                    'status' => 'error',
                    'code' => 500,
                    'message' => 'Layanan sedang mengalami gangguan. Silakan coba beberapa saat lagi.',
                ], 500);
            }

            if ($status >= 400) {
                $status = $status >= 500 ? 500 : $status;
                $messages = [
                    403 => ['Akses tidak diizinkan', 'Anda tidak memiliki izin untuk membuka halaman ini.'],
                    404 => ['Halaman tidak ditemukan', 'Halaman yang Anda cari mungkin sudah dipindahkan atau tidak tersedia.'],
                    405 => ['Permintaan tidak dapat diproses', 'Silakan kembali dan gunakan tindakan yang tersedia.'],
                    419 => ['Sesi berakhir', 'Muat ulang halaman lalu coba kembali.'],
                    429 => ['Terlalu banyak permintaan', 'Tunggu sebentar sebelum mencoba kembali.'],
                    500 => ['Terjadi gangguan', 'Layanan sedang mengalami gangguan. Silakan coba beberapa saat lagi.'],
                ];
                [$title, $message] = $messages[$status] ?? $messages[500];

                return response()->view('errors.general', compact('status', 'title', 'message'), $status);
            }

            return null;
        });
    })->create();
