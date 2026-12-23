<?php

namespace Ssdev\Headless\Features\Shop\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Ssdev\Headless\Features\Shop\SessionCart;

/**
 * The cart an API client keeps itself and sends along.
 *
 * @mixin FormRequest
 */
trait ReadsCartItems
{
    /**
     * @return array<string, mixed>
     */
    protected function itemRules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:'.SessionCart::MAX_LINES],
            'items.*.variant_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:'.SessionCart::MAX_QUANTITY],
        ];
    }

    /**
     * @return array<int, int> quantities keyed by variant
     */
    public function quantities(): array
    {
        return array_map(intval(...), array_column($this->validated('items'), 'quantity', 'variant_id'));
    }
}
