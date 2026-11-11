<?php

namespace App\Domain\Claims\Enums;

/**
 * Lifecycle states of a reimbursement claim.
 *
 * Every claim starts as Pending. Approved and Rejected are final: once a
 * claim reaches either state it can never change again.
 */
enum ClaimStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    /**
     * Human-readable label for display.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
        };
    }

    /**
     * Whether a decision has been made and the claim can no longer change.
     */
    public function isFinal(): bool
    {
        return $this !== self::Pending;
    }

    /**
     * All status values as plain strings, for validation rules.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
