<?php

namespace App\Application\Services;

use App\Domain\Claims\Contracts\ClaimRepository;
use App\Domain\Claims\Models\Claim;
use App\Domain\Claims\ValueObjects\ClaimFilters;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Finds claims for the operations team and exports them as CSV.
 */
final class ClaimSearchService
{
    /**
     * Column headings of the CSV export.
     *
     * @var list<string>
     */
    public const CSV_HEADINGS = [
        'Reference',
        'Member Number',
        'Member Name',
        'Policy Number',
        'Healthcare Provider',
        'Treatment Date',
        'Amount',
        'Status',
        'Submitted At (UTC)',
        'Reviewed At (UTC)',
        'Rejection Reason',
    ];

    /**
     * @param  ClaimRepository  $claims  Source of claims.
     */
    public function __construct(private readonly ClaimRepository $claims) {}

    /**
     * One page of claims matching the filters.
     *
     * @return LengthAwarePaginator<int, Claim>
     */
    public function search(ClaimFilters $filters, int $page, int $perPage): LengthAwarePaginator
    {
        return $this->claims->paginate($filters, $page, $perPage);
    }

    /**
     * Every claim matching the filters as CSV rows, headings first.
     * Rows are produced lazily so the export never holds the whole
     * result set in memory.
     *
     * @return iterable<int, list<string>>
     */
    public function exportRows(ClaimFilters $filters): iterable
    {
        yield self::CSV_HEADINGS;

        foreach ($this->claims->lazy($filters) as $claim) {
            yield array_map($this->neutraliseFormula(...), [
                $claim->reference,
                $claim->policy->member->member_number,
                $claim->policy->member->full_name,
                $claim->policy->policy_number,
                $claim->provider->name,
                $claim->treatment_date->toDateString(),
                $claim->amount,
                $claim->status->label(),
                (string) $claim->created_at?->format('Y-m-d H:i:s'),
                (string) $claim->reviewed_at?->format('Y-m-d H:i:s'),
                (string) $claim->rejection_reason,
            ]);
        }
    }

    /**
     * Guard against CSV injection: a cell that a spreadsheet would run as a
     * formula (it starts with =, +, -, @, tab or carriage return) is prefixed
     * with an apostrophe so it is shown as text. Free text such as provider
     * names and rejection reasons comes from users.
     */
    private function neutraliseFormula(string $value): string
    {
        return $value !== '' && str_contains("=+-@\t\r", $value[0]) ? "'".$value : $value;
    }
}
