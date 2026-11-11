<?php

namespace App\Presentation\Http\Requests;

use App\Domain\Claims\Enums\ClaimSort;
use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\ValueObjects\ClaimFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Query parameters for finding claims: search by member number, filter by
 * status, sort, and paginate. Shared by the list and the CSV export.
 */
class ListClaimsRequest extends FormRequest
{
    /**
     * Validation rules.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'member_number' => ['sometimes', 'nullable', 'string', 'max:20'],
            'member_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'status' => ['sometimes', 'nullable', Rule::in(ClaimStatus::values())],
            'sort' => ['sometimes', 'nullable', Rule::in(ClaimSort::values())],
            'direction' => ['sometimes', 'nullable', Rule::in(['asc', 'desc'])],
            'page' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:'.config('claims.pagination.max_per_page')],
        ];
    }

    /**
     * Messages written for the operations team.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.in' => 'The status must be one of: '.implode(', ', ClaimStatus::values()).'.',
            'sort.in' => 'Claims can be sorted by: '.implode(', ', ClaimSort::values()).'.',
            'direction.in' => 'The sort direction must be "asc" or "desc".',
        ];
    }

    /**
     * The validated criteria. Without a sort, the newest claims come first.
     */
    public function filters(): ClaimFilters
    {
        $input = $this->validated();

        return new ClaimFilters(
            memberNumber: isset($input['member_number']) ? trim((string) $input['member_number']) : null,
            memberId: isset($input['member_id']) ? (int) $input['member_id'] : null,
            status: isset($input['status']) ? ClaimStatus::from($input['status']) : null,
            sort: isset($input['sort']) ? ClaimSort::from($input['sort']) : ClaimSort::SubmittedAt,
            descending: ($input['direction'] ?? 'desc') === 'desc',
        );
    }

    /**
     * The requested page number, starting at 1.
     */
    public function pageNumber(): int
    {
        return (int) ($this->validated('page') ?? 1);
    }

    /**
     * The requested page size, or the configured default.
     */
    public function perPage(): int
    {
        return (int) ($this->validated('per_page') ?? config('claims.pagination.default_per_page'));
    }
}
