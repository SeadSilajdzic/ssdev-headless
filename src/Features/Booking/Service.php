<?php

namespace Ssdev\Headless\Features\Booking;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property ?string $description
 * @property int $duration_minutes
 * @property int $buffer_minutes
 * @property ?string $price
 * @property bool $is_active
 * @property ?Carbon $created_at
 */
final class Service extends Model
{
    protected $table = 'booking_services';

    protected $fillable = ['name', 'description', 'duration_minutes', 'buffer_minutes', 'price', 'is_active'];

    protected $casts = ['duration_minutes' => 'integer', 'buffer_minutes' => 'integer', 'price' => 'decimal:2', 'is_active' => 'boolean'];

    /**
     * @return BelongsToMany<Provider, $this>
     */
    public function providers(): BelongsToMany
    {
        return $this->belongsToMany(Provider::class, 'booking_provider_service');
    }

    /**
     * @return HasMany<Appointment, $this>
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
