<?php

namespace App\Application\DTOs;

use App\Domain\Members\Models\Member;

/**
 * A member with the coverage information the operations team needs.
 */
final readonly class MemberCoverage
{
    /**
     * @param  Member  $member  The insured person.
     * @param  PolicyCoverage|null  $current  The policy covering today, if any.
     * @param  list<PolicyCoverage>  $policies  Every policy of the member, newest first.
     */
    public function __construct(
        public Member $member,
        public ?PolicyCoverage $current,
        public array $policies,
    ) {}
}
