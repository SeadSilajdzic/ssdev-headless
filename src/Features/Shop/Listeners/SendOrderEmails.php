<?php

namespace Ssdev\Headless\Features\Shop\Listeners;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Notification;
use Ssdev\Headless\Features\Shop\Events\OrderPlaced;
use Ssdev\Headless\Features\Shop\Events\OrderStatusChanged;
use Ssdev\Headless\Features\Shop\Notifications\OrderCancelled;
use Ssdev\Headless\Features\Shop\Notifications\OrderConfirmed;
use Ssdev\Headless\Features\Shop\Notifications\OrderNotification;
use Ssdev\Headless\Features\Shop\Notifications\OrderReceived;
use Ssdev\Headless\Features\Shop\Notifications\OrderShipped;
use Ssdev\Headless\Features\Shop\OrderStatus;
use Ssdev\Headless\Features\Shop\ShopPermission;
use Ssdev\Headless\Permissions\ActiveMembers;

final class SendOrderEmails
{
    public function __construct(
        private ActiveMembers $members,
        private Repository $config,
    ) {}

    public function placed(OrderPlaced $event): void
    {
        $this->send($event->order->email, new OrderConfirmed($event->order));

        if ($this->config->get('headless.shop.notify_staff')) {
            $this->members->holding(ShopPermission::Orders)->each(fn (User $user) => $this->send($user->getEmailForVerification(), new OrderReceived($event->order)));
        }
    }

    public function statusChanged(OrderStatusChanged $event): void
    {
        $notification = match ($event->order->status) {
            OrderStatus::Shipped => new OrderShipped($event->order),
            OrderStatus::Cancelled => new OrderCancelled($event->order),
            default => null,
        };

        if ($notification !== null) {
            $this->send($event->order->email, $notification);
        }
    }

    private function send(string $email, OrderNotification $notification): void
    {
        // The order stands even when the mail server does not answer.
        rescue(fn () => Notification::route('mail', $email)->notify($notification));
    }
}
