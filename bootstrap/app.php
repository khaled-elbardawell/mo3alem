<?php

use App\Http\Middleware\Admin\EnsureUserIsAdmin;
use App\Http\Middleware\General\EnsurePasswordIsChanged;
use App\Http\Middleware\General\EnsureTrustedApiClient;
use App\Http\Middleware\General\EnsureUserIsActive;
use App\Http\Middleware\Site\SetRobotsHeader;
use App\Http\Middleware\Teacher\EnsureUserIsTeacher;
use App\Http\Responses\General\ApiExceptionResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(SetRobotsHeader::class);
        $middleware->trimStrings(except: ['characters']);
        $middleware->alias([
            'active' => EnsureUserIsActive::class,
            'admin' => EnsureUserIsAdmin::class,
            'password.changed' => EnsurePasswordIsChanged::class,
            'trusted-api-client' => EnsureTrustedApiClient::class,
            'teacher' => EnsureUserIsTeacher::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (Response $response): Response {
            $response->headers->set('X-Robots-Tag', 'noindex,nofollow');

            return $response;
        });

        $exceptions->render(
            fn (Throwable $exception, Request $request) => (new ApiExceptionResponse)($exception, $request),
        );

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('saved-wheels*')
                || $request->is('api/*')
                || $request->is('qr-codes*')
                || $request->is('certificates*')
                || $request->is('smart-boards*')
                || $request->is('smart-board-sessions*')
                || $request->is('smart-board-assets*')
                || $request->is('tools/qr/render')
                || $request->is('activity-metrics')
                || $request->expectsJson(),
        );
    })->create();
