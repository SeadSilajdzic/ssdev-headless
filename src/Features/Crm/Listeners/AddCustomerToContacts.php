<?php

namespace Ssdev\Headless\Features\Crm\Listeners;

use Illuminate\Database\ConnectionInterface;
use Ssdev\Headless\Features\Booking\Events\AppointmentBooked;
use Ssdev\Headless\Features\Crm\CustomerContacts;
use Ssdev\Headless\Features\Shop\Events\OrderPlaced;

/**
 * An order or appointment stands even when its contact cannot be saved.
 */
final class AddCustomerToContacts
{
    public function __construct(
        private CustomerContacts $contacts,
        private ConnectionInterface $database,
    ) {}

    public function booked(AppointmentBooked $event): void
    {
        $this->add($event->appointment->customer_name, $event->appointment->customer_email, $event->appointment->customer_phone);
    }

    public function ordered(OrderPlaced $event): void
    {
        $this->add($event->order->customer_name, $event->order->email, $event->order->phone);
    }

    private function add(string $name, ?string $email, ?string $phone): void
    {
        // On PostgreSQL a failed query would otherwise spoil a transaction the application has open around the order.
        rescue(fn () => $this->database->transaction(fn () => $this->contacts->add($name, $email, $phone)));
    }
}
