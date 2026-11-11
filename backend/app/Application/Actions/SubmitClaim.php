<?php

namespace App\Application\Actions;

use App\Application\Contracts\BusinessCalendar;
use App\Application\Contracts\TransactionManager;
use App\Application\DTOs\SubmitClaimData;
use App\Domain\Claims\Contracts\ClaimRepository;
use App\Domain\Claims\Exceptions\TreatmentDateInFutureException;
use App\Domain\Claims\Exceptions\TreatmentNotCoveredException;
use App\Domain\Claims\Models\Claim;
use App\Domain\Policies\Contracts\PolicyRepository;
use App\Domain\Providers\Contracts\HealthcareProviderRepository;

/**
 * Use case: record a reimbursement claim for a member.
 *
 * Rules enforced here:
 *  - the treatment date cannot be in the future;
 *  - the treatment date must fall within one of the member's coverage
 *    periods, both boundary days included.
 *
 * The remaining benefit is deliberately not checked: a claim may be submitted
 * regardless of it, and sufficiency is judged only at approval time.
 */
final class SubmitClaim
{
    /**
     * @param  PolicyRepository  $policies  Finds the policy covering the treatment date.
     * @param  HealthcareProviderRepository  $providers  Resolves the provider by name.
     * @param  ClaimRepository  $claims  Stores the new claim.
     * @param  BusinessCalendar  $calendar  Supplies today's date in the business timezone.
     * @param  TransactionManager  $transactions  Makes provider and claim creation atomic.
     */
    public function __construct(
        private readonly PolicyRepository $policies,
        private readonly HealthcareProviderRepository $providers,
        private readonly ClaimRepository $claims,
        private readonly BusinessCalendar $calendar,
        private readonly TransactionManager $transactions,
    ) {}

    /**
     * Submit the claim. The new claim is always Pending.
     *
     * @throws TreatmentDateInFutureException When the treatment has not happened yet.
     * @throws TreatmentNotCoveredException When no policy of the member covers the date.
     */
    public function execute(SubmitClaimData $data): Claim
    {
        $today = $this->calendar->today();

        if ($data->treatmentDate->toDateString() > $today->toDateString()) {
            throw new TreatmentDateInFutureException($data->treatmentDate, $today);
        }

        $policy = $this->policies->findCovering($data->memberId, $data->treatmentDate);

        if ($policy === null) {
            throw new TreatmentNotCoveredException($data->treatmentDate);
        }

        return $this->transactions->run(function () use ($data, $policy): Claim {
            $provider = $this->providers->findOrCreateByName($data->providerName);

            return $this->claims->createPending($policy, $provider, $data->treatmentDate, $data->amount);
        });
    }
}
