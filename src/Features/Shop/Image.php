<?php

namespace Ssdev\Headless\Features\Shop;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $product_id
 * @property string $path
 * @property int $position
 */
final class Image extends Model
{
    protected $table = 'shop_images';

    protected $fillable = ['path', 'position'];

    protected $casts = ['position' => 'integer'];
}
