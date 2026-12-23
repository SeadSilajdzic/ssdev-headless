<?php

namespace Ssdev\Headless\Features\Shop;

use Illuminate\Database\Eloquent\Model;
use Ssdev\Headless\Support\Money;

/**
 * @property int $id
 * @property string $name
 * @property string $price
 * @property ?string $free_from
 * @property bool $is_active
 */
final class ShippingMethod extends Model
{
    protected $table = 'shop_shipping_methods';

    protected $fillable = ['name', 'price', 'free_from', 'is_active'];

    protected $casts = ['price' => 'decimal:2', 'free_from' => 'decimal:2', 'is_active' => 'boolean'];

    public function costInCents(int $subtotalInCents): int
    {
        $isFree = $this->free_from !== null && $subtotalInCents >= Money::toCents($this->free_from);

        return $isFree ? 0 : Money::toCents($this->price);
    }
}
