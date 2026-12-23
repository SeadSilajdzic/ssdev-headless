<?php

namespace Ssdev\Headless\Features\Booking;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $reference
 * @property int $service_id
 * @property int $provider_id
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property CarbonImmutable $busy_until
 * @property AppointmentStatus $status
 * @property ?string $price
 * @property string $customer_name
 * @property ?string $customer_email
 * @property ?string $customer_phone
 * @property ?string $note
 * @property ?Carbon $cancelled_at
 * @property ?Carbon $created_at
 * @property-read Service $service
 * @property-read Provider $provider
 */
final class Appointment extends Model
{
    protected $table = 'booking_appointments';

    protected $fillable = ['customer_name', 'customer_email', 'customer_phone', 'note'];

    protected $casts = [
        'starts_at' => 'immutable_datetime',
        'ends_at' => 'immutable_datetime',
        'busy_until' => 'immutable_datetime',
        'status' => AppointmentStatus::class,
        'price' => 'decimal:2',
        'cancelled_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * @return BelongsTo<Provider, $this>
     */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function isCancelled(): bool
    {
        return $this->status === AppointmentStatus::Cancelled;
    }
}
