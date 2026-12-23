<?php

namespace Ssdev\Headless\Features\Shop;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $number
 * @property string $reference
 * @property OrderStatus $status
 * @property string $customer_name
 * @property string $email
 * @property ?string $phone
 * @property string $address
 * @property string $postal_code
 * @property string $city
 * @property string $country
 * @property ?string $note
 * @property string $shipping_method
 * @property string $payment_method
 * @property string $currency
 * @property string $subtotal
 * @property string $shipping
 * @property string $total
 * @property ?string $tax
 * @property ?Carbon $paid_at
 * @property ?Carbon $created_at
 * @property-read Collection<int, OrderLine> $lines
 */
final class Order extends Model
{
    protected $table = 'shop_orders';

    protected $fillable = ['customer_name', 'email', 'phone', 'address', 'postal_code', 'city', 'country', 'note'];

    protected $casts = [
        'number' => 'integer',
        'status' => OrderStatus::class,
        'subtotal' => 'decimal:2',
        'shipping' => 'decimal:2',
        'total' => 'decimal:2',
        'tax' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    /**
     * @return HasMany<OrderLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(OrderLine::class);
    }

    public function isAwaitingPayment(): bool
    {
        return $this->paid_at === null && $this->status !== OrderStatus::Cancelled;
    }
}
