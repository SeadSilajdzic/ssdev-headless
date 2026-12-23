<?php

namespace Ssdev\Headless\Features\Crm;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Carbon;
use Ssdev\Headless\Support\Records\BelongsToUsers;

/**
 * @property int $id
 * @property ?int $owner_id
 * @property int $stage_id
 * @property ?int $contact_id
 * @property ?int $company_id
 * @property string $title
 * @property string $amount
 * @property ?Carbon $expected_close_on
 * @property ?Carbon $closed_at
 * @property ?Carbon $created_at
 * @property ?Carbon $updated_at
 * @property-read ?User $owner
 * @property-read Stage $stage
 * @property-read ?Contact $contact
 * @property-read ?Company $company
 */
final class Deal extends Model
{
    use BelongsToUsers;

    protected $table = 'crm_deals';

    protected $fillable = ['owner_id', 'contact_id', 'company_id', 'title', 'amount', 'expected_close_on'];

    protected $casts = ['amount' => 'decimal:2', 'expected_close_on' => 'date', 'closed_at' => 'datetime'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsToUser('owner_id');
    }

    /**
     * @return BelongsTo<Stage, $this>
     */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    /**
     * @return BelongsTo<Contact, $this>
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return MorphMany<Activity, $this>
     */
    public function activities(): MorphMany
    {
        return $this->morphMany(Activity::class, 'subject');
    }
}
