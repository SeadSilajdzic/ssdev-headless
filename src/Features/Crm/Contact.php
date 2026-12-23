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
 * @property ?int $company_id
 * @property string $name
 * @property ?string $email
 * @property ?string $phone
 * @property ?string $job_title
 * @property ?Carbon $created_at
 * @property ?Carbon $updated_at
 * @property-read ?User $owner
 * @property-read ?Company $company
 */
final class Contact extends Model
{
    use BelongsToUsers;

    protected $table = 'crm_contacts';

    protected $fillable = ['owner_id', 'company_id', 'name', 'email', 'phone', 'job_title'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsToUser('owner_id');
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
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
