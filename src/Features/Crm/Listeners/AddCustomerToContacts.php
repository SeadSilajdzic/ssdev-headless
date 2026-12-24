<?php

namespace Ssdev\Headless\Features\Crm\Listeners;

use Ssdev\Headless\Features\Booking\Events\AppointmentBooked;
use Ssdev\Headless\Features\Crm\CustomerContacts;
use Ssdev\Headless\Features\Shop\Events\OrderPlaced;

/**
 * An order or appointment stands even when its contact cannot be saved.
 */
final class AddCustomerToContacts
{
    public function __construct(private CustomerContacts $contacts) {}

    public function booked(AppointmentBooked $event): void
    {
        $appointment = $event->appointment;

        rescue(fn () => $this->contacts->add($appointment->customer_name, $appointment->customer_email, $appointment->customer_phone));
    }

    public function ordered(OrderPlaced $event): void
    {
        $order = $event->order;

        rescue(fn () => $this->contacts->add($order->customer_name, $order->email, $order->phone));
    }
}
