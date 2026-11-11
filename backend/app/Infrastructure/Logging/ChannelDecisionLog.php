<?php

namespace App\Infrastructure\Logging;

use App\Application\Contracts\DecisionLog;
use App\Domain\Claims\Models\Claim;
use App\Domain\Policies\ValueObjects\BenefitSummary;
use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\Shared\ValueObjects\Money;
use Psr\Log\LoggerInterface;

/**
 * Writes review decisions as structured log entries: a stable event name
 * plus the facts needed to audit the decision. Amounts are decimal strings.
 */
final class ChannelDecisionLog implements DecisionLog
{
    /**
     * @param  LoggerInterface  $logger  The channel that stores decisions.
     */
    public function __construct(private readonly LoggerInterface $logger) {}

    /**
     * {@inheritDoc}
     */
    public function approved(Claim $claim, BenefitSummary $before): void
    {
        $remainingAfter = $before->remaining()->subtract(Money::of($claim->amount));

        $this->logger->info('claim.approved', $this->claimFacts($claim) + [
            'annual_limit' => $before->annualLimit->toString(),
            'remaining_before' => $before->remaining()->toString(),
            'remaining_after' => $remainingAfter->toString(),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    public function rejected(Claim $claim): void
    {
        $this->logger->info('claim.rejected', $this->claimFacts($claim) + [
            'reason' => $claim->rejection_reason,
        ]);
    }

    /**
     * {@inheritDoc}
     */
    public function refused(int $claimId, string $action, DomainException $reason): void
    {
        $this->logger->warning('claim.decision_refused', [
            'claim_id' => $claimId,
            'action' => $action,
            'code' => $reason->errorCode(),
            'message' => $reason->getMessage(),
            'details' => $reason->details(),
        ]);
    }

    /**
     * Facts shared by every successful decision.
     *
     * @return array<string, mixed>
     */
    private function claimFacts(Claim $claim): array
    {
        return [
            'claim_id' => $claim->id,
            'reference' => $claim->reference,
            'member_number' => $claim->policy->member->member_number,
            'policy_number' => $claim->policy->policy_number,
            'amount' => $claim->amount,
            'decided_at' => $claim->reviewed_at?->toIso8601ZuluString(),
        ];
    }
}
