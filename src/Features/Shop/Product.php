<?php

namespace Ssdev\Headless\Features\Shop;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property ?int $category_id
 * @property string $name
 * @property string $slug
 * @property ?string $description
 * @property bool $is_active
 * @property ?Carbon $created_at
 * @property-read ?Category $category
 * @property-read Collection<int, Variant> $variants
 * @property-read Collection<int, Image> $images
 */
final class Product extends Model
{
    protected $table = 'shop_products';

    protected $fillable = ['category_id', 'name', 'slug', 'description', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<Variant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(Variant::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<Image, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(Image::class)->orderBy('position')->orderBy('id');
    }
}
