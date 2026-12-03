<?php

use App\Http\Middleware\RequestCorrelation;
use App\Http\Middleware\TravelerSession;
use App\Support\PartnerEvents;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', api: __DIR__.'/../routes/api.php', commands: __DIR__.'/../routes/console.php')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(RequestCorrelation::class);
        $middleware->alias(['traveler.session' => TravelerSession::class]);
        $middleware->trimStrings(except: ['password', 'password_confirmation']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (Throwable $error) {
            if (request()->is('api/*', 'wisata/api/*')) {
                logger()->error('Permintaan API gagal.', ['type' => $error::class, 'route' => request()->route()?->uri()]);

                return false;
            }

            return null;
        });
        $exceptions->shouldRenderJsonWhen(fn (Request $request, Throwable $e) => $request->is('api/*', 'wisata/api/*') || $request->expectsJson());
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*', 'wisata/api/*')) {
                return response()->json(['message' => 'Data tidak valid.', 'errors' => $e->errors(), 'code' => 'VALIDATION_ERROR'], 422);
            }
        });
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if (! $request->is('api/*', 'wisata/api/*')) {
                return null;
            }
            $status = $e->getStatusCode();
            if (in_array($status, [403, 404], true) && $request->user() && $request->is('api/v1/partner/organizations/*', 'wisata/api/partner/organizations/*', '*/umkm/organizations/*', '*/organizations/*/*/*/media')) {
                $org = filter_var($request->route('organization'), FILTER_VALIDATE_INT);
                if ($org && DB::table('organizations')->where('id', $org)->exists()) {
                    PartnerEvents::record($request, $org, 'akses_kelola_ditolak', details: ['outcome' => 'denied', 'http_status' => $status, 'requested_destination' => filter_var($request->route('destination'), FILTER_VALIDATE_INT) ?: null]);
                }
            }
            $code = [401 => 'UNAUTHENTICATED', 403 => 'FORBIDDEN', 404 => 'NOT_FOUND', 405 => 'METHOD_NOT_ALLOWED', 409 => 'CONFLICT', 419 => 'CSRF_EXPIRED', 429 => 'TOO_MANY_REQUESTS'][$status] ?? 'HTTP_ERROR';

            return response()->json(['message' => [401 => 'Silakan masuk.', 403 => 'Akses ditolak.', 404 => 'Data tidak ditemukan.', 405 => 'Metode tidak tersedia.', 409 => 'Data telah berubah atau akses sudah terdaftar. Muat ulang sebelum melanjutkan.', 419 => 'Sesi formulir kedaluwarsa. Muat ulang halaman.', 429 => 'Terlalu banyak permintaan.'][$status] ?? 'Permintaan gagal.', 'errors' => (object) [], 'code' => $code], $status, $e->getHeaders());
        });
        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->is('api/*', 'wisata/api/*')) {
                return response()->json(['message' => 'Kesalahan server. Coba lagi nanti.', 'errors' => (object) [], 'code' => 'INTERNAL_ERROR'], 500);
            }
        });
    })->create();
