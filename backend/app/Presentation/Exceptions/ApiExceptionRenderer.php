<?php

namespace App\Presentation\Exceptions;

use App\Domain\Shared\Exceptions\DomainException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Converts every exception into one consistent JSON error shape:
 *
 *   { "message": string, "code": string, "errors"?: object, "details"?: object }
 *
 * "message" is safe to show to a user, "code" is stable for programs,
 * "errors" lists validation problems per field, and "details" carries
 * structured facts about a business rule violation.
 */
final class ApiExceptionRenderer
{
    /**
     * @param  bool  $debug  Whether to expose exception internals for unexpected errors.
     */
    public function __construct(private readonly bool $debug) {}

    /**
     * Build the JSON response for an exception.
     */
    public function render(Throwable $exception): JsonResponse
    {
        return match (true) {
            $exception instanceof ValidationException => $this->validation($exception),
            $exception instanceof DomainException => $this->domain($exception),
            $exception instanceof NotFoundHttpException => $this->notFound($exception),
            $exception instanceof HttpExceptionInterface => $this->http($exception),
            default => $this->unexpected($exception),
        };
    }

    /**
     * Invalid input: one list of messages per field.
     */
    private function validation(ValidationException $exception): JsonResponse
    {
        return $this->respond(
            Response::HTTP_UNPROCESSABLE_ENTITY,
            'validation_failed',
            'The submitted information is invalid. Please review the highlighted fields.',
            ['errors' => $exception->errors()],
        );
    }

    /**
     * Business rule violation, described by the exception itself.
     */
    private function domain(DomainException $exception): JsonResponse
    {
        $extra = array_filter([
            'errors' => $exception->fieldErrors(),
            'details' => $exception->details(),
        ]);

        return $this->respond(
            $exception->httpStatus(),
            $exception->errorCode(),
            $exception->getMessage(),
            $extra,
        );
    }

    /**
     * Unknown route or missing record.
     */
    private function notFound(NotFoundHttpException $exception): JsonResponse
    {
        $previous = $exception->getPrevious();

        $message = $previous instanceof ModelNotFoundException
            ? sprintf('%s not found.', class_basename($previous->getModel()))
            : 'The requested resource was not found.';

        return $this->respond(Response::HTTP_NOT_FOUND, 'not_found', $message);
    }

    /**
     * Any other HTTP-level error: method not allowed, too many requests, ...
     */
    private function http(HttpExceptionInterface $exception): JsonResponse
    {
        $status = $exception->getStatusCode();

        [$code, $message] = match ($status) {
            Response::HTTP_METHOD_NOT_ALLOWED => ['method_not_allowed', 'Method Not Allowed'],
            Response::HTTP_TOO_MANY_REQUESTS => ['too_many_requests', 'Too many requests. Please wait a moment and try again.'],
            default => ['http_error', Response::$statusTexts[$status] ?? 'Request failed.'],
        };

        // Keep headers such as Retry-After that tell the client when to try again.
        return $this->respond($status, $code, $message)->withHeaders($exception->getHeaders());
    }

    /**
     * Defect or infrastructure failure. Internals are exposed only in debug mode.
     */
    private function unexpected(Throwable $exception): JsonResponse
    {
        $extra = $this->debug
            ? ['debug' => [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
                'file' => $exception->getFile().':'.$exception->getLine(),
            ]]
            : [];

        return $this->respond(
            Response::HTTP_INTERNAL_SERVER_ERROR,
            'server_error',
            'An unexpected error occurred. Please try again.',
            $extra,
        );
    }

    /**
     * Assemble the error envelope.
     *
     * @param  array<string, mixed>  $extra
     */
    private function respond(int $status, string $code, string $message, array $extra = []): JsonResponse
    {
        return new JsonResponse(['message' => $message, 'code' => $code] + $extra, $status);
    }
}
