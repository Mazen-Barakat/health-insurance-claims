<?php

namespace App\Domain\Claims\Exceptions;

use App\Domain\Policies\ValueObjects\BenefitSummary;
use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\Shared\ValueObjects\Money;

/**
 * Approval is unavailable because the requested amount is larger than the
 * policy's remaining benefit. The reviewer can still reject the claim.
 */
final class InsufficientBenefitException extends DomainException
{
    /**
     * @param  Money  $requested  The amount the claim asks for.
     * @param  BenefitSummary  $benefit  The policy's benefit position at the time of the check.
     */
    public function __construct(
        private readonly Money $requested,
        private readonly BenefitSummary $benefit,
    ) {
        parent::__construct(sprintf(
            'Approval is unavailable: the requested amount (%s) exceeds the remaining benefit (%s) by %s.',
            self::format($requested),
            self::format($benefit->remaining()),
            self::format($this->shortfall()),
        ));
    }

    /**
     * {@inheritDoc}
     */
    public function errorCode(): string
    {
        return 'insufficient_benefit';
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
            'requested_amount' => $this->requested->toString(),
            'remaining_benefit' => $this->benefit->remaining()->toString(),
            'shortfall' => $this->shortfall()->toString(),
            'annual_limit' => $this->benefit->annualLimit->toString(),
            'approved_total' => $this->benefit->approvedTotal->toString(),
        ];
    }

    /**
     * How much the requested amount exceeds the remaining benefit.
     */
    private function shortfall(): Money
    {
        return $this->requested->subtract($this->benefit->remaining());
    }

    /**
     * Format an amount with thousands separators for the message.
     */
    private static function format(Money $amount): string
    {
        [$whole, $fraction] = explode('.', $amount->toString());

        return number_format((int) $whole).'.'.$fraction;
    }
}
