<?php

namespace Ssdev\Headless\Features\Cms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * An image in the library, used as a cover or inside a text.
 *
 * @property int $id
 * @property string $name
 * @property ?string $alt
 * @property string $path
 * @property ?Carbon $created_at
 */
final class Media extends Model
{
    protected $table = 'cms_media';

    protected $fillable = ['name', 'alt', 'path'];
}
