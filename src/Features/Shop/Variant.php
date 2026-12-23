<?php

namespace Ssdev\Headless\Features\Shop;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What is actually sold: every product has at least one, with its own price and stock.
 *
 * @property int $id
 * @property int $product_id
 * @property ?string $name
 * @property ?string $sku
 * @property string $price
 * @property ?int $stock
 * @property int $position
 * @property-read Product $product
 */
final class Variant extends Model
{
    protected $table = 'shop_variants';

    protected $fillable = ['name', 'sku', 'price', 'stock', 'position'];

    protected $casts = ['price' => 'decimal:2', 'stock' => 'integer', 'position' => 'integer'];

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function isInStock(int $quantity = 1): bool
    {
        return $this->stock === null || $this->stock >= $quantity;
    }
}
