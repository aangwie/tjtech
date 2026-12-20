<?php

use App\Http\Middleware\AuthenticateApiToken;
use App\Http\Middleware\CheckRole;
use App\Http\Middleware\ForceConnectionMode;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: [
            '/payment/webhook',
        ]);
        $middleware->append(ForceConnectionMode::class);
        $middleware->alias([
            'role' => CheckRole::class,
            'api.token' => AuthenticateApiToken::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Tangani token CSRF/sesi yang sudah kedaluwarsa dengan ramah.
        // Tanpa ini Laravel menampilkan halaman "419 Page Expired" yang membingungkan.
        $exceptions->render(function (Throwable $e, Request $request) {
            $isCsrfTokenMismatch = $e instanceof TokenMismatchException
                || ($e instanceof HttpException && $e->getStatusCode() === 419);

            if (! $isCsrfTokenMismatch) {
                return null;
            }

            $message = 'Sesi Anda telah berakhir. Silakan muat ulang halaman lalu coba lagi.';

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => false,
                    'message' => $message,
                ], 419);
            }

            return redirect()
                ->back(fallback: route('login'))
                ->withInput($request->except(['password', 'password_confirmation', '_token']))
                ->with('error', $message);
        });
    })->create();
