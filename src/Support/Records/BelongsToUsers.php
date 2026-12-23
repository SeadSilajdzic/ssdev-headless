<?php

namespace Ssdev\Headless\Support\Records;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User;

/**
 * Relations to the application's own user model.
 */
trait BelongsToUsers
{
    /**
     * @return BelongsTo<User, $this>
     */
    private function belongsToUser(string $foreignKey): BelongsTo
    {
        /** @var class-string<User> $model */
        $model = config('auth.providers.users.model');

        return $this->belongsTo($model, $foreignKey);
    }
}
