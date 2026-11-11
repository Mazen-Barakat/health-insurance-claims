<?php

namespace App\Domain\Shared\Exceptions;

use RuntimeException;

/**
 * Base class for violations of a business rule.
 *
 * Domain exceptions describe an expected outcome (for example "this claim was
 * already decided"), not a defect. Each one carries a stable machine-readable
 * code and the HTTP status the API should answer with, so the presentation
 * layer can translate them uniformly without knowing each rule.
 */
abstract class DomainException extends RuntimeException
{
    /**
     * Stable, machine-readable identifier for this rule violation.
     */
    abstract public function errorCode(): string;

    /**
     * HTTP status code that best represents this violation.
     */
    abstract public function httpStatus(): int;

    /**
     * Structured facts about the violation that a client can present.
     *
     * @return array<string, mixed>
     */
    public function details(): array
    {
        return [];
    }

    /**
     * Messages keyed by the input field responsible for the violation, so a
     * form can show the problem next to the right field. Empty when the
     * violation is not tied to a single field.
     *
     * @return array<string, list<string>>
     */
    public function fieldErrors(): array
    {
        return [];
    }
}
