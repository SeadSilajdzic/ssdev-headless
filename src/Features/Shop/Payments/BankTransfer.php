<?php

namespace Ssdev\Headless\Features\Shop\Payments;

use Illuminate\Contracts\Config\Repository;
use Ssdev\Headless\Features\Shop\Order;

/**
 * Offered once headless.shop.bank_details says where to send the money.
 */
final class BankTransfer implements PaymentMethod
{
    public function __construct(private Repository $config) {}

    public function key(): string
    {
        return 'bank_transfer';
    }

    public function label(): string
    {
        return __('headless::shop.payments.bank_transfer');
    }

    public function isAvailable(): bool
    {
        return $this->details() !== '';
    }

    public function instructions(Order $order): string
    {
        return __('headless::shop.payments.bank_transfer_instructions', ['details' => $this->details(), 'number' => $order->number]);
    }

    public function isOnline(): bool
    {
        return false;
    }

    public function paymentUrl(Order $order): ?string
    {
        return null;
    }

    private function details(): string
    {
        return trim((string) $this->config->get('headless.shop.bank_details'));
    }
}
