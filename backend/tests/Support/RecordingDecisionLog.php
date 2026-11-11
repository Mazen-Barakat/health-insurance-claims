<?php

namespace Tests\Support;

use App\Application\Contracts\DecisionLog;
use App\Domain\Claims\Models\Claim;
use App\Domain\Policies\ValueObjects\BenefitSummary;
use App\Domain\Shared\Exceptions\DomainException;

/**
 * Decision log that remembers what it was told, for unit tests.
 */
final class RecordingDecisionLog implements DecisionLog
{
    /**
     * Recorded events, in order: [event, claim id, extra].
     *
     * @var list<array{0: string, 1: int|null, 2: mixed}>
     */
    public array $events = [];

    /**
     * {@inheritDoc}
     */
    public function approved(Claim $claim, BenefitSummary $before): void
    {
        $this->events[] = ['approved', $claim->id, $before->remaining()->toString()];
    }

    /**
     * {@inheritDoc}
     */
    public function rejected(Claim $claim): void
    {
        $this->events[] = ['rejected', $claim->id, $claim->rejection_reason];
    }

    /**
     * {@inheritDoc}
     */
    public function refused(int $claimId, string $action, DomainException $reason): void
    {
        $this->events[] = ["{$action} refused", $claimId, $reason->errorCode()];
    }
}
