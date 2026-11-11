<?php

namespace App\Application\Services;

use App\Application\Contracts\BusinessCalendar;
use App\Application\DTOs\MemberCoverage;
use App\Application\DTOs\PolicyCoverage;
use App\Domain\Members\Contracts\MemberRepository;
use App\Domain\Members\Models\Member;
use App\Domain\Policies\Enums\CoverageState;
use App\Domain\Policies\Models\Policy;
use App\Domain\Policies\ValueObjects\BenefitSummary;
use App\Domain\Shared\ValueObjects\Money;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Answers "what coverage does this member have, and how much benefit is left?".
 */
final class CoverageService
{
    /**
     * @param  MemberRepository  $members  Source of members with policies and claim totals.
     * @param  BusinessCalendar  $calendar  Supplies today's date in the business timezone.
     */
    public function __construct(
        private readonly MemberRepository $members,
        private readonly BusinessCalendar $calendar,
    ) {}

    /**
     * Coverage for every member, ordered by member number.
     *
     * @param  string|null  $search  Optional text matched against name and member number.
     * @return list<MemberCoverage>
     */
    public function listMembers(?string $search = null): array
    {
        return $this->members
            ->allWithPolicies($search)
            ->map(fn (Member $member): MemberCoverage => $this->describe($member))
            ->all();
    }

    /**
     * Coverage for one member.
     *
     * @throws ModelNotFoundException When the member does not exist.
     */
    public function getMember(int $memberId): MemberCoverage
    {
        return $this->describe($this->members->getWithPolicies($memberId));
    }

    /**
     * Build the coverage view of a member from their loaded policies.
     */
    private function describe(Member $member): MemberCoverage
    {
        $today = $this->calendar->today()->toDateString();

        $policies = $member->policies
            ->map(fn (Policy $policy): PolicyCoverage => new PolicyCoverage(
                $policy,
                $this->summarise($policy),
                $this->stateOn($policy, $today),
            ))
            ->values()
            ->all();

        $current = null;
        foreach ($policies as $coverage) {
            if ($coverage->isActive()) {
                $current = $coverage;
                break;
            }
        }

        return new MemberCoverage($member, $current, $policies);
    }

    /**
     * Benefit position from the claim totals loaded alongside the policy.
     * A policy without claims has null totals, which count as zero.
     */
    private function summarise(Policy $policy): BenefitSummary
    {
        return new BenefitSummary(
            Money::of($policy->annual_limit),
            Money::of((string) ($policy->getAttribute('approved_total') ?? '0')),
            Money::of((string) ($policy->getAttribute('pending_total') ?? '0')),
        );
    }

    /**
     * Where the given day falls relative to the policy's coverage period.
     */
    private function stateOn(Policy $policy, string $day): CoverageState
    {
        return match (true) {
            $policy->covers($day) => CoverageState::Active,
            $day > $policy->coverage_end->toDateString() => CoverageState::Expired,
            default => CoverageState::Upcoming,
        };
    }
}
