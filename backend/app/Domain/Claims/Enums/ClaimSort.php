<?php

namespace App\Domain\Claims\Enums;

/**
 * Columns the claims list can be ordered by.
 *
 * Only these values are accepted from clients, so user input never reaches
 * an ORDER BY clause directly.
 */
enum ClaimSort: string
{
    case SubmittedAt = 'submitted_at';
    case TreatmentDate = 'treatment_date';
    case Amount = 'amount';
    case Status = 'status';
    case MemberNumber = 'member_number';

    /**
     * All sort keys as plain strings, for validation rules.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
