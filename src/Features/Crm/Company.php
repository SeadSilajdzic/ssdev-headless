<?php

namespace Ssdev\Headless\Features\Crm;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Carbon;
use Ssdev\Headless\Support\Records\BelongsToUsers;

/**
 * @property int $id
 * @property ?int $owner_id
 * @property string $name
 * @property ?string $website
 * @property ?string $email
 * @property ?string $phone
 * @property ?string $address
 * @property ?string $city
 * @property ?string $country
 * @property ?Carbon $created_at
 * @property ?Carbon $updated_at
 * @property-read ?User $owner
 */
final class Company extends Model
{
    use BelongsToUsers;

    protected $table = 'crm_companies';

    protected $fillable = ['owner_id', 'name', 'website', 'email', 'phone', 'address', 'city', 'country'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsToUser('owner_id');
    }

    /**
     * @return HasMany<Contact, $this>
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    /**
     * @return HasMany<Deal, $this>
     */
    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }

    /**
     * @return MorphMany<Activity, $this>
     */
    public function activities(): MorphMany
    {
        return $this->morphMany(Activity::class, 'subject');
    }
}
