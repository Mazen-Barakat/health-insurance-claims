<?php

namespace App\Domain\Claims\Exceptions;

use App\Domain\Shared\Exceptions\DomainException;
use Carbon\CarbonInterface;

/**
 * The member has no policy whose coverage dates include the treatment date.
 * This also covers members who have no policy at all.
 */
final class TreatmentNotCoveredException extends DomainException
{
    /**
     * @param  CarbonInterface  $treatmentDate  The date given on the claim.
     */
    public function __construct(private readonly CarbonInterface $treatmentDate)
    {
        parent::__construct("The treatment date is outside the member's coverage period.");
    }

    /**
     * {@inheritDoc}
     */
    public function errorCode(): string
    {
        return 'treatment_not_covered';
    }

    /**
     * {@inheritDoc}
     */
    public function httpStatus(): int
    {
        return 422;
    }

    /**
     * {@inheritDoc}
     */
    public function details(): array
    {
        return ['treatment_date' => $this->treatmentDate->toDateString()];
    }

    /**
     * {@inheritDoc}
     */
    public function fieldErrors(): array
    {
        return ['treatment_date' => [$this->getMessage()]];
    }
}
