<?php

namespace Ssdev\Headless\Features\Shop\Notifications;

use Ssdev\Headless\Features\Shop\Payments\PaymentMethods;

final class OrderConfirmed extends CustomerNotification
{
    protected function texts(): string
    {
        return 'confirmed';
    }

    protected function closing(): array
    {
        $instructions = app(PaymentMethods::class)->of($this->order)?->instructions($this->order);

        return $instructions === null ? [] : array_values(array_filter(array_map(trim(...), explode("\n", $instructions))));
    }
}
