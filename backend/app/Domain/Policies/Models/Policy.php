<?php

namespace App\Domain\Policies\Models;

use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\Models\Claim;
use App\Domain\Members\Models\Member;
use Carbon\CarbonInterface;
use Database\Factories\PolicyFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * An agreement defining a member's coverage dates and annual reimbursement limit.
 *
 * @property int $id
 * @property int $member_id
 * @property string $policy_number
 * @property Carbon $coverage_start First covered day (inclusive).
 * @property Carbon $coverage_end Last covered day (inclusive).
 * @property string $annual_limit Decimal string with two fraction digits.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Member $member
 * @property-read Collection<int, Claim> $claims
 */
class Policy extends Model
{
    /** @use HasFactory<PolicyFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * Attributes that may be mass assigned.
     *
     * @var list<string>
     */
    protected $fillable = [
        'member_id',
        'policy_number',
        'coverage_start',
        'coverage_end',
        'annual_limit',
    ];

    /**
     * Attribute casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'coverage_start' => 'date',
            'coverage_end' => 'date',
            'annual_limit' => 'decimal:2',
        ];
    }

    /**
     * The member this policy covers, including archived members.
     *
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class)->withTrashed();
    }

    /**
     * Claims made against this policy.
     *
     * @return HasMany<Claim, $this>
     */
    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }

    /**
     * Limit the query to policies whose coverage includes the given date.
     * Both the start and the end date are covered days.
     *
     * @param  Builder<Policy>  $query
     * @return Builder<Policy>
     */
    public function scopeCovering(Builder $query, CarbonInterface|string $date): Builder
    {
        $day = $date instanceof CarbonInterface ? $date->toDateString() : $date;

        return $query
            ->where($this->qualifyColumn('coverage_start'), '<=', $day)
            ->where($this->qualifyColumn('coverage_end'), '>=', $day);
    }

    /**
     * Add the approved and pending claim totals to each policy as the
     * "approved_total" and "pending_total" attributes, in the same query.
     *
     * @param  Builder<Policy>  $query
     * @return Builder<Policy>
     */
    public function scopeWithClaimTotals(Builder $query): Builder
    {
        return $query->withSum(
            ['claims as approved_total' => fn (Builder $claims) => $claims->where('status', ClaimStatus::Approved->value)],
            'amount',
        )->withSum(
            ['claims as pending_total' => fn (Builder $claims) => $claims->where('status', ClaimStatus::Pending->value)],
            'amount',
        );
    }

    /**
     * Whether the given date falls within the coverage period (inclusive).
     */
    public function covers(CarbonInterface|string $date): bool
    {
        $day = $date instanceof CarbonInterface ? $date->toDateString() : $date;

        return $day >= $this->coverage_start->toDateString()
            && $day <= $this->coverage_end->toDateString();
    }

    /**
     * Factory used by tests and seeders.
     */
    protected static function newFactory(): PolicyFactory
    {
        return PolicyFactory::new();
    }
}
