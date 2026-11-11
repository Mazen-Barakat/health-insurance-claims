<?php

namespace App\Domain\Claims\Exceptions;

use App\Domain\Shared\Exceptions\DomainException;
use Carbon\CarbonInterface;

/**
 * A claim was submitted for treatment that has not happened yet.
 * Claims reimburse treatment the member has already paid for.
 */
final class TreatmentDateInFutureException extends DomainException
{
    /**
     * @param  CarbonInterface  $treatmentDate  The date given on the claim.
     * @param  CarbonInterface  $today  Today in the business timezone.
     */
    public function __construct(
        private readonly CarbonInterface $treatmentDate,
        private readonly CarbonInterface $today,
    ) {
        parent::__construct('The treatment date cannot be in the future.');
    }

    /**
     * {@inheritDoc}
     */
    public function errorCode(): string
    {
        return 'treatment_date_in_future';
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
        return [
            'treatment_date' => $this->treatmentDate->toDateString(),
            'today' => $this->today->toDateString(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function fieldErrors(): array
    {
        return ['treatment_date' => [$this->getMessage()]];
    }
}
