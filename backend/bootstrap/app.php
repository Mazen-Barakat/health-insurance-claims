<?php

use App\Domain\Shared\Exceptions\DomainException;
use App\Presentation\Exceptions\ApiExceptionRenderer;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Requests arrive through Nginx (and the Vite proxy in development).
        // Trust forwarded client addresses only from private networks, so
        // rate limits count real clients rather than the proxy.
        $middleware->trustProxies(at: ['127.0.0.1', '10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Business rule violations are expected outcomes, not incidents to log.
        $exceptions->dontReport(DomainException::class);

        // This service is an API only: every error is answered as JSON in one shape.
        $exceptions->render(
            fn (Throwable $exception) => (new ApiExceptionRenderer((bool) config('app.debug')))->render($exception)
        );
    })->create();
