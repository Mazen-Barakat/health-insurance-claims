<?php

namespace App\Domain\Providers\Models;

use App\Domain\Claims\Models\Claim;
use Database\Factories\HealthcareProviderFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * The clinic, hospital, or organisation that provided treatment.
 *
 * @property int $id
 * @property string $name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, Claim> $claims
 */
class HealthcareProvider extends Model
{
    /** @use HasFactory<HealthcareProviderFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * Attributes that may be mass assigned.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
    ];

    /**
     * The canonical form of a provider name: surrounding and repeated
     * whitespace collapsed. Letter case is handled by the column collation.
     */
    public static function normaliseName(string $name): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $name));
    }

    /**
     * Claims for treatment given by this provider.
     *
     * @return HasMany<Claim, $this>
     */
    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }

    /**
     * Factory used by tests and seeders.
     */
    protected static function newFactory(): HealthcareProviderFactory
    {
        return HealthcareProviderFactory::new();
    }
}
