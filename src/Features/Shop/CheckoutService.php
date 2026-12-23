<?php

namespace Ssdev\Headless\Features\Shop;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Ssdev\Headless\Features\Shop\Events\OrderPlaced;
use Ssdev\Headless\Features\Shop\Payments\PaymentMethod;
use Ssdev\Headless\Support\Money;

final class CheckoutService
{
    public const REFERENCE_LENGTH = 40;

    private const NUMBER_ATTEMPTS = 10;

    private const DEADLOCK_ATTEMPTS = 3;

    public function __construct(
        private OrderRepository $orders,
        private ProductRepository $products,
        private Repository $config,
        private ConnectionInterface $database,
        private Dispatcher $events,
    ) {}

    /**
     * @param  ?string  $expectedTotal  what the customer saw; a different amount is refused rather than charged
     */
    public function place(Cart $cart, CustomerAddress $address, ShippingMethod $shipping, PaymentMethod $payment, ?string $expectedTotal): Order
    {
        if ($cart->isEmpty()) {
            throw ValidationException::withMessages(['items' => __('headless::shop.errors.empty_cart')]);
        }

        if ($cart->isAdjusted) {
            throw $this->soldOut();
        }

        $order = $this->prepare($cart, $address, $shipping, $payment);

        if ($expectedTotal !== null && Money::toCents($expectedTotal) !== Money::toCents($order->total)) {
            throw ValidationException::withMessages(['total' => __('headless::shop.errors.total_changed')]);
        }

        $order = $this->saveWithNumber($order, $cart)->load('lines');
        $this->events->dispatch(new OrderPlaced($order));

        return $order;
    }

    private function prepare(Cart $cart, CustomerAddress $address, ShippingMethod $shipping, PaymentMethod $payment): Order
    {
        $subtotal = $cart->subtotalInCents();
        $cost = $shipping->costInCents($subtotal);

        $order = new Order($address->toColumns());
        $order->reference = Str::random(self::REFERENCE_LENGTH);
        $order->status = OrderStatus::New;
        $order->shipping_method = $shipping->name;
        $order->payment_method = $payment->key();
        $order->currency = (string) $this->config->get('headless.shop.currency');
        $order->subtotal = Money::fromCents($subtotal);
        $order->shipping = Money::fromCents($cost);
        $order->total = Money::fromCents($subtotal + $cost);
        $order->tax = $this->includedTax($subtotal + $cost);

        return $order;
    }

    /**
     * Two orders at the same moment may count to the same number; the unique index refuses one, which counts again.
     */
    private function saveWithNumber(Order $prepared, Cart $cart): Order
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return $this->database->transaction(fn () => $this->save($prepared->replicate(), $cart), self::DEADLOCK_ATTEMPTS);
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt === self::NUMBER_ATTEMPTS) {
                    throw $exception;
                }
            }
        }
    }

    private function save(Order $order, Cart $cart): Order
    {
        $order->number = $this->orders->nextNumber();
        $order->save();

        // Always in the same order, so two carts with the same products cannot wait for each other.
        $lines = $cart->lines;
        usort($lines, fn (CartLine $a, CartLine $b) => $a->variant->id <=> $b->variant->id);

        foreach ($lines as $line) {
            if (! $this->products->takeFromStock($line->variant, $line->quantity)) {
                throw $this->soldOut();
            }

            $order->lines()->create([
                'variant_id' => $line->variant->id,
                'product_name' => $line->variant->product->name,
                'variant_name' => $line->variant->name,
                'sku' => $line->variant->sku,
                'unit_price' => $line->variant->price,
                'quantity' => $line->quantity,
                'total' => Money::fromCents($line->totalInCents()),
            ]);
        }

        return $order;
    }

    private function includedTax(int $totalInCents): ?string
    {
        $rate = $this->config->get('headless.shop.tax_rate');

        return $rate === null ? null : Money::fromCents((int) round($totalInCents - $totalInCents / (1 + (float) $rate / 100)));
    }

    private function soldOut(): ValidationException
    {
        return ValidationException::withMessages(['items' => __('headless::shop.errors.sold_out')]);
    }
}
