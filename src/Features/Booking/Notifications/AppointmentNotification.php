<?php

namespace Ssdev\Headless\Features\Booking\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Ssdev\Headless\Features\Booking\Appointment;
use Ssdev\Headless\Features\Booking\BookingClock;

abstract class AppointmentNotification extends Notification
{
    public function __construct(public readonly Appointment $appointment) {}

    /**
     * Name of the texts under booking.mail.
     */
    abstract protected function texts(): string;

    /**
     * Where the button leads; without a URL the email has no button.
     */
    abstract protected function url(): ?string;

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $startsAt = app(BookingClock::class)->local($this->appointment->starts_at);
        $values = [
            'app' => (string) config('app.name'),
            'service' => $this->appointment->service->name,
            'provider' => $this->appointment->provider->name,
            'customer' => $this->appointment->customer_name,
            'time' => $startsAt->locale(app()->getLocale())->isoFormat('LLLL').' ('.$startsAt->format('T').')',
        ];

        $message = (new MailMessage)
            ->subject($this->text('subject', $values))
            ->line($this->text('intro', $values))
            ->line(__('headless::booking.mail.what', $values))
            ->line(__('headless::booking.mail.when', $values));

        return $this->url() === null ? $message : $message->action($this->text('action', $values), $this->url());
    }

    /**
     * @param  array<string, string>  $values
     */
    private function text(string $key, array $values): string
    {
        return __("headless::booking.mail.{$this->texts()}.{$key}", $values);
    }
}
