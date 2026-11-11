<?php

namespace App\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A rejection must explain itself: the reason is required.
 */
class RejectClaimRequest extends FormRequest
{
    /**
     * Validation rules.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'reason' => ['bail', 'required', 'string', 'min:5', 'max:1000'],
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
            'reason.required' => 'Please give a reason for rejecting this claim.',
            'reason.string' => 'The rejection reason must be text.',
            'reason.min' => 'The rejection reason must be at least 5 characters.',
            'reason.max' => 'The rejection reason cannot be longer than 1000 characters.',
        ];
    }

    /**
     * The validated reason.
     */
    public function reason(): string
    {
        return (string) $this->validated('reason');
    }
}
