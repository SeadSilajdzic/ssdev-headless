<?php

namespace Ssdev\Headless\Features\Shop;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Validation\ValidationException;
use Ssdev\Headless\Features\Shop\Events\OrderPaid;
use Ssdev\Headless\Features\Shop\Events\OrderStatusChanged;

final class OrderService
{
    public function __construct(
        private OrderRepository $orders,
        private ProductRepository $products,
        private ConnectionInterface $database,
        private Dispatcher $events,
    ) {}

    public function changeStatus(Order $order, OrderStatus $status): Order
    {
        $changed = $this->database->transaction(function () use (&$order, $status): bool {
            // Locked, so cancelling twice at once cannot return the goods to stock twice.
            $order = $this->orders->findForUpdate($order);

            if ($order->status === $status) {
                return false;
            }

            if ($order->status === OrderStatus::Cancelled) {
                throw ValidationException::withMessages(['status' => __('headless::shop.errors.cancelled_is_final')]);
            }

            if ($status === OrderStatus::Cancelled) {
                $this->returnGoods($order);
            }

            $order->forceFill(['status' => $status])->save();

            return true;
        });

        if ($changed) {
            $this->events->dispatch(new OrderStatusChanged($order));
        }

        return $order;
    }

    /**
     * Safe to call again for the same payment, as payment services repeat their messages.
     */
    public function markPaid(Order $order): Order
    {
        $changed = $this->database->transaction(function () use (&$order): bool {
            $order = $this->orders->findForUpdate($order);

            return $order->paid_at === null && $order->forceFill(['paid_at' => now()])->save();
        });

        if ($changed) {
            $this->events->dispatch(new OrderPaid($order));
        }

        return $order;
    }

    public function markUnpaid(Order $order): Order
    {
        $order->forceFill(['paid_at' => null])->save();

        return $order;
    }

    private function returnGoods(Order $order): void
    {
        foreach ($order->lines->whereNotNull('variant_id')->sortBy('variant_id') as $line) {
            $this->products->returnToStock((int) $line->variant_id, $line->quantity);
        }
    }
}
