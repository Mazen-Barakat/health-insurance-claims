<?php

namespace App\Domain\Claims\Exceptions;

use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Shared\Exceptions\DomainException;
use Carbon\CarbonInterface;

/**
 * A decision was attempted on a claim that is already approved or rejected.
 * Decisions are final and can never be changed or repeated.
 */
final class ClaimAlreadyDecidedException extends DomainException
{
    /**
     * @param  ClaimStatus  $status  The final status the claim already has.
     * @param  CarbonInterface|null  $reviewedAt  When that decision was made.
     */
    public function __construct(
        private readonly ClaimStatus $status,
        private readonly ?CarbonInterface $reviewedAt = null,
    ) {
        parent::__construct(sprintf(
            'This claim has already been %s and can no longer be changed.',
            strtolower($status->label()),
        ));
    }

    /**
     * {@inheritDoc}
     */
    public function errorCode(): string
    {
        return 'claim_already_decided';
    }

    /**
     * {@inheritDoc}
     */
    public function httpStatus(): int
    {
        return 409;
    }

    /**
     * {@inheritDoc}
     */
    public function details(): array
    {
        return [
            'status' => $this->status->value,
            'reviewed_at' => $this->reviewedAt?->toIso8601ZuluString(),
        ];
    }
}
