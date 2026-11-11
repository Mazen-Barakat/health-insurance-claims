<?php

namespace App\Application\DTOs;

use App\Domain\Shared\ValueObjects\Money;
use Carbon\CarbonImmutable;

/**
 * Everything needed to submit a claim, already validated for shape.
 */
final readonly class SubmitClaimData
{
    /**
     * @param  int  $memberId  The member requesting reimbursement.
     * @param  string  $providerName  Name of the clinic or hospital that gave the treatment.
     * @param  CarbonImmutable  $treatmentDate  Calendar day the treatment took place.
     * @param  Money  $amount  Requested reimbursement, greater than zero.
     */
    public function __construct(
        public int $memberId,
        public string $providerName,
        public CarbonImmutable $treatmentDate,
        public Money $amount,
    ) {}
}
