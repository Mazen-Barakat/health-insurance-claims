<?php

namespace App\Domain\Claims\ValueObjects;

use App\Domain\Claims\Enums\ClaimSort;
use App\Domain\Claims\Enums\ClaimStatus;

/**
 * Criteria for finding claims: who, in which status, and in what order.
 */
final readonly class ClaimFilters
{
    /**
     * @param  string|null  $memberNumber  Text to find within member numbers (case-insensitive).
     * @param  int|null  $memberId  Restrict to one member exactly.
     * @param  ClaimStatus|null  $status  Restrict to one status.
     * @param  ClaimSort  $sort  Column to order by.
     * @param  bool  $descending  Whether the order is descending.
     */
    public function __construct(
        public ?string $memberNumber = null,
        public ?int $memberId = null,
        public ?ClaimStatus $status = null,
        public ClaimSort $sort = ClaimSort::SubmittedAt,
        public bool $descending = true,
    ) {}
}
