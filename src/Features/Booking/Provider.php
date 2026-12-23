<?php

namespace Ssdev\Headless\Features\Booking;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Carbon;
use Ssdev\Headless\Support\Records\BelongsToUsers;

/**
 * Whatever can be booked: a person, a room or a piece of equipment.
 *
 * @property int $id
 * @property ?int $user_id
 * @property string $name
 * @property bool $is_active
 * @property ?Carbon $created_at
 * @property-read ?User $user
 * @property-read Collection<int, Service> $services
 * @property-read Collection<int, WorkingHours> $workingHours
 */
final class Provider extends Model
{
    use BelongsToUsers;

    protected $table = 'booking_providers';

    protected $fillable = ['name', 'user_id', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsToUser('user_id');
    }

    /**
     * @return BelongsToMany<Service, $this>
     */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'booking_provider_service')->orderBy('name');
    }

    /**
     * @return HasMany<WorkingHours, $this>
     */
    public function workingHours(): HasMany
    {
        return $this->hasMany(WorkingHours::class)->orderBy('weekday')->orderBy('starts_at');
    }

    /**
     * @return HasMany<TimeOff, $this>
     */
    public function timeOff(): HasMany
    {
        return $this->hasMany(TimeOff::class);
    }

    /**
     * @return HasMany<Appointment, $this>
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
