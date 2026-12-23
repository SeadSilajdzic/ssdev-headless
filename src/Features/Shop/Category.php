<?php

namespace Ssdev\Headless\Features\Shop;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 */
final class Category extends Model
{
    protected $table = 'shop_categories';

    protected $fillable = ['name', 'slug'];

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
