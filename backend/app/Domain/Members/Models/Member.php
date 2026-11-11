<?php

namespace App\Domain\Members\Models;

use App\Domain\Claims\Models\Claim;
use App\Domain\Policies\Models\Policy;
use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A person covered by health insurance.
 *
 * @property int $id
 * @property string $member_number Unique business identifier, e.g. "MBR-100001".
 * @property string $full_name
 * @property Carbon $date_of_birth
 * @property string|null $email
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, Policy> $policies
 * @property-read Collection<int, Claim> $claims
 */
class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * Attributes that may be mass assigned.
     *
     * @var list<string>
     */
    protected $fillable = [
        'member_number',
        'full_name',
        'date_of_birth',
        'email',
    ];

    /**
     * Attribute casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
        ];
    }

    /**
     * Policies held by the member, one per coverage period.
     *
     * @return HasMany<Policy, $this>
     */
    public function policies(): HasMany
    {
        return $this->hasMany(Policy::class);
    }

    /**
     * All claims made under any of the member's policies.
     *
     * @return HasManyThrough<Claim, Policy, $this>
     */
    public function claims(): HasManyThrough
    {
        return $this->hasManyThrough(Claim::class, Policy::class);
    }

    /**
     * Factory used by tests and seeders.
     */
    protected static function newFactory(): MemberFactory
    {
        return MemberFactory::new();
    }
}
