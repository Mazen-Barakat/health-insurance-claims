<?php

namespace App\Domain\Claims\Models;

use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\Exceptions\ClaimAlreadyDecidedException;
use App\Domain\Policies\Models\Policy;
use App\Domain\Providers\Models\HealthcareProvider;
use Carbon\CarbonInterface;
use Database\Factories\ClaimFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * A request to be reimbursed for treatment the member has already paid for.
 *
 * @property int $id
 * @property int $policy_id
 * @property int $healthcare_provider_id
 * @property Carbon $treatment_date
 * @property string $amount Decimal string with two fraction digits.
 * @property ClaimStatus $status
 * @property string|null $rejection_reason Present only when rejected.
 * @property Carbon|null $reviewed_at When the claim was approved or rejected.
 * @property Carbon|null $created_at Submission time.
 * @property Carbon|null $updated_at
 * @property-read string $reference Display reference, e.g. "CLM-000042".
 * @property-read Policy $policy
 * @property-read HealthcareProvider $provider
 */
class Claim extends Model
{
    /** @use HasFactory<ClaimFactory> */
    use HasFactory;

    /**
     * Attributes that may be mass assigned.
     *
     * @var list<string>
     */
    protected $fillable = [
        'policy_id',
        'healthcare_provider_id',
        'treatment_date',
        'amount',
        'status',
        'rejection_reason',
        'reviewed_at',
    ];

    /**
     * Default attribute values: every new claim starts as Pending.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => ClaimStatus::Pending->value,
    ];

    /**
     * Attribute casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'treatment_date' => 'date',
            'amount' => 'decimal:2',
            'status' => ClaimStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * The policy that covered the treatment date. Archived policies are
     * included: a claim must always be able to show what it was made against.
     *
     * @return BelongsTo<Policy, $this>
     */
    public function policy(): BelongsTo
    {
        return $this->belongsTo(Policy::class)->withTrashed();
    }

    /**
     * The healthcare provider that gave the treatment, including archived ones.
     *
     * @return BelongsTo<HealthcareProvider, $this>
     */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(HealthcareProvider::class, 'healthcare_provider_id')->withTrashed();
    }

    /**
     * Display reference derived from the primary key, so no redundant
     * identifier has to be stored or kept unique.
     *
     * @return Attribute<string, never>
     */
    protected function reference(): Attribute
    {
        return Attribute::get(fn (): string => sprintf('CLM-%06d', $this->id));
    }

    /**
     * Limit the query to claims in the given status.
     *
     * @param  Builder<Claim>  $query
     * @return Builder<Claim>
     */
    public function scopeWithStatus(Builder $query, ClaimStatus $status): Builder
    {
        return $query->where($this->qualifyColumn('status'), $status->value);
    }

    /**
     * Whether the claim is still awaiting a decision.
     */
    public function isPending(): bool
    {
        return $this->status === ClaimStatus::Pending;
    }

    /**
     * Record the decision to approve the claim.
     *
     * @throws ClaimAlreadyDecidedException When the claim is not pending.
     */
    public function approve(CarbonInterface $at): void
    {
        $this->assertPending();

        $this->status = ClaimStatus::Approved;
        $this->rejection_reason = null;
        $this->reviewed_at = $at;
    }

    /**
     * Record the decision to reject the claim, with the reason given.
     *
     * @throws ClaimAlreadyDecidedException When the claim is not pending.
     * @throws InvalidArgumentException When the reason is blank.
     */
    public function reject(string $reason, CarbonInterface $at): void
    {
        $this->assertPending();

        $reason = trim($reason);

        if ($reason === '') {
            throw new InvalidArgumentException('A rejection requires a reason.');
        }

        $this->status = ClaimStatus::Rejected;
        $this->rejection_reason = $reason;
        $this->reviewed_at = $at;
    }

    /**
     * Guard for final decisions: only a pending claim may be decided.
     *
     * @throws ClaimAlreadyDecidedException When the claim is approved or rejected.
     */
    private function assertPending(): void
    {
        if (! $this->isPending()) {
            throw new ClaimAlreadyDecidedException($this->status, $this->reviewed_at);
        }
    }

    /**
     * Factory used by tests and seeders.
     */
    protected static function newFactory(): ClaimFactory
    {
        return ClaimFactory::new();
    }
}
