<?php

namespace Ssdev\Headless\Features\Booking;

use Illuminate\Database\Eloquent\Model;

/**
 * One stretch of a weekday, 1 for Monday to 7 for Sunday, as HH:MM in the booking timezone.
 *
 * @property int $id
 * @property int $provider_id
 * @property int $weekday
 * @property string $starts_at
 * @property string $ends_at
 */
final class WorkingHours extends Model
{
    public $timestamps = false;

    protected $table = 'booking_working_hours';

    protected $fillable = ['weekday', 'starts_at', 'ends_at'];

    protected $casts = ['weekday' => 'integer'];
}
