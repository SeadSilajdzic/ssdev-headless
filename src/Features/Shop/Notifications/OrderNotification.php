<?php

namespace Ssdev\Headless\Features\Shop\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Ssdev\Headless\Features\Shop\Order;
use Ssdev\Headless\Features\Shop\OrderLine;

abstract class OrderNotification extends Notification
{
    public function __construct(public readonly Order $order) {}

    /**
     * Name of the texts under shop.mail.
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
        $message = (new MailMessage)->subject($this->text('subject'))->line($this->text('intro'));

        foreach ($this->order->lines as $line) {
            $message->line($this->describe($line));
        }

        $message->line(__('headless::shop.mail.total', ['total' => $this->order->total, 'currency' => $this->order->currency]));

        foreach ($this->closing() as $paragraph) {
            $message->line($paragraph);
        }

        return $this->url() === null ? $message : $message->action($this->text('action'), $this->url());
    }

    /**
     * @return list<string> paragraphs under the total
     */
    protected function closing(): array
    {
        return [];
    }

    private function describe(OrderLine $line): string
    {
        return __('headless::shop.mail.line', [
            'quantity' => $line->quantity,
            'product' => $line->displayName(),
            'total' => $line->total,
            'currency' => $this->order->currency,
        ]);
    }

    private function text(string $key): string
    {
        return __("headless::shop.mail.{$this->texts()}.{$key}", ['number' => $this->order->number, 'customer' => $this->order->customer_name]);
    }
}
