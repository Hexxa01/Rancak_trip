<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', api: __DIR__.'/../routes/api.php', commands: __DIR__.'/../routes/console.php')
    ->withMiddleware(function (Middleware $middleware): void {})
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request, Throwable $e) => $request->is('api/*') || $request->expectsJson());
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Data tidak valid.', 'errors' => $e->errors(), 'code' => 'VALIDATION_ERROR'], 422);
            }
        });
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }
            $status = $e->getStatusCode();
            $code = [401 => 'UNAUTHENTICATED', 403 => 'FORBIDDEN', 404 => 'NOT_FOUND', 405 => 'METHOD_NOT_ALLOWED', 429 => 'TOO_MANY_REQUESTS'][$status] ?? 'HTTP_ERROR';

            return response()->json(['message' => [401 => 'Silakan masuk.', 403 => 'Akses ditolak.', 404 => 'Data tidak ditemukan.', 405 => 'Metode tidak tersedia.', 429 => 'Terlalu banyak permintaan.'][$status] ?? 'Permintaan gagal.', 'errors' => (object) [], 'code' => $code], $status, $e->getHeaders());
        });
        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Kesalahan server. Coba lagi nanti.', 'errors' => (object) [], 'code' => 'INTERNAL_ERROR'], 500);
            }
        });
    })->create();
