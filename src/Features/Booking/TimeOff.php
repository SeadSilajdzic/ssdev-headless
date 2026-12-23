<?php

namespace Ssdev\Headless\Features\Booking;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property ?int $provider_id
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property ?string $reason
 * @property-read ?Provider $provider
 */
final class TimeOff extends Model
{
    protected $table = 'booking_time_off';

    protected $fillable = ['provider_id', 'starts_at', 'ends_at', 'reason'];

    protected $casts = ['starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime'];

    /**
     * @return BelongsTo<Provider, $this>
     */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }
}
