<?php

use App\Http\Middleware\ActiveRole;
use App\Http\Middleware\ExternalAccess;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\NoStoreHistory;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            SecurityHeaders::class,
            NoStoreHistory::class,
        ]);

        $middleware->alias([
            'active_role' => ActiveRole::class,
            'external' => ExternalAccess::class,
        ]);

        // An already-authenticated visitor hitting /login (or any guest-only
        // route) goes to the role inbox, not the landing page. Without this,
        // `RedirectIfAuthenticated` falls back to the route named `home`, which
        // is `/` — the public landing page.
        $middleware->redirectUsersTo('/beranda');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Full-page error screens (TRD §7.5, DESIGN -> Pola Layar, Galat). JSON
        // callers and form validation keep their own responses: Inertia reads
        // a 422 JSON body for inline field errors, so it must pass through.
        $exceptions->respond(function (SymfonyResponse $response, Throwable $exception, Request $request): SymfonyResponse {
            $status = $response->getStatusCode();
            $statuses = [401, 403, 404, 409, 419, 422, 429, 500, 503];

            if (! in_array($status, $statuses, true)) {
                return $response;
            }

            if ($exception instanceof ValidationException) {
                return $response;
            }

            if ($request->expectsJson() && ! $request->header('X-Inertia')) {
                return $response;
            }

            $error = Inertia::render('errors/'.$status, ['status' => $status])
                ->toResponse($request)
                ->setStatusCode($status);

            // The rate-limit screen shows how long to wait (DESIGN -> Pola Layar, Galat).
            $retryAfter = $response->headers->get('Retry-After');

            if ($retryAfter !== null) {
                $error->headers->set('Retry-After', $retryAfter);
            }

            return $error;
        });
    })->create();
