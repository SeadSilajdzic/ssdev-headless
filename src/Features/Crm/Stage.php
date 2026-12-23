<?php

namespace Ssdev\Headless\Features\Crm;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property StageType $type
 * @property int $position
 */
final class Stage extends Model
{
    protected $table = 'crm_stages';

    protected $fillable = ['name', 'type', 'position'];

    protected $casts = ['type' => StageType::class, 'position' => 'integer'];

    /**
     * @return HasMany<Deal, $this>
     */
    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }
}
