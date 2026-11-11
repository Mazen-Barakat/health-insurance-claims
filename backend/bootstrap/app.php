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
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Business rule violations are expected outcomes, not incidents to log.
        $exceptions->dontReport(DomainException::class);

        // This service is an API only: every error is answered as JSON in one shape.
        $exceptions->render(
            fn (Throwable $exception) => (new ApiExceptionRenderer((bool) config('app.debug')))->render($exception)
        );
    })->create();
