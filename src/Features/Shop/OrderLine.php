<?php

namespace Ssdev\Headless\Features\Shop;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $order_id
 * @property ?int $variant_id
 * @property string $product_name
 * @property ?string $variant_name
 * @property ?string $sku
 * @property string $unit_price
 * @property int $quantity
 * @property string $total
 */
final class OrderLine extends Model
{
    public $timestamps = false;

    protected $table = 'shop_order_lines';

    protected $fillable = ['variant_id', 'product_name', 'variant_name', 'sku', 'unit_price', 'quantity', 'total'];

    protected $casts = ['unit_price' => 'decimal:2', 'quantity' => 'integer', 'total' => 'decimal:2'];

    public function displayName(): string
    {
        return $this->variant_name === null ? $this->product_name : "{$this->product_name} ({$this->variant_name})";
    }
}
