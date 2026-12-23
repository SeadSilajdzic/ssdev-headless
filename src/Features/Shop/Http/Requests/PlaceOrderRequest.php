<?php

namespace Ssdev\Headless\Features\Shop\Http\Requests;

/**
 * The checkout of an API client, which sends the cart with it.
 */
final class PlaceOrderRequest extends CheckoutRequest
{
    use ReadsCartItems;

    public function rules(): array
    {
        return [...$this->itemRules(), ...parent::rules()];
    }
}
