<?php

namespace App\Presentation\Http\Requests;

use App\Application\DTOs\SubmitClaimData;
use App\Domain\Shared\ValueObjects\Money;
use App\Presentation\Http\Rules\MonetaryAmount;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the shape of a claim submission: required fields are present and
 * well formed. Business rules that need stored data (coverage dates, today's
 * date) are enforced by the SubmitClaim use case.
 */
class SubmitClaimRequest extends FormRequest
{
    /**
     * Validation rules.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'member_id' => ['bail', 'required', 'integer', Rule::exists('members', 'id')->withoutTrashed()],
            'provider_name' => ['bail', 'required', 'string', 'min:2', 'max:255'],
            'treatment_date' => ['bail', 'required', 'string', 'date_format:Y-m-d'],
            'amount' => ['bail', 'required', new MonetaryAmount],
        ];
    }

    /**
     * Messages written for the operations team rather than for developers.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'member_id.required' => 'Please select a member.',
            'member_id.integer' => 'The selected member is invalid.',
            'member_id.exists' => 'The selected member does not exist.',
            'provider_name.required' => 'Please enter the healthcare provider.',
            'provider_name.string' => 'The healthcare provider must be text.',
            'provider_name.min' => 'The healthcare provider must be at least 2 characters.',
            'provider_name.max' => 'The healthcare provider cannot be longer than 255 characters.',
            'treatment_date.required' => 'Please enter the treatment date.',
            'treatment_date.string' => 'The treatment date must be a valid date (YYYY-MM-DD).',
            'treatment_date.date_format' => 'The treatment date must be a valid date (YYYY-MM-DD).',
            'amount.required' => 'Please enter the requested amount.',
        ];
    }

    /**
     * The validated input as an application DTO.
     */
    public function toData(): SubmitClaimData
    {
        $amount = $this->validated('amount');

        return new SubmitClaimData(
            memberId: (int) $this->validated('member_id'),
            providerName: (string) $this->validated('provider_name'),
            treatmentDate: CarbonImmutable::createFromFormat('!Y-m-d', $this->validated('treatment_date')),
            amount: Money::of(is_string($amount) ? trim($amount) : (string) $amount),
        );
    }
}
