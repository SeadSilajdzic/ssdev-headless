<?php

namespace Ssdev\Headless\Features\Booking;

final class CustomerDetails
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $email,
        public readonly ?string $phone,
        public readonly ?string $note,
    ) {}

    /**
     * @return array<string, ?string>
     */
    public function toColumns(): array
    {
        return ['customer_name' => $this->name, 'customer_email' => $this->email, 'customer_phone' => $this->phone, 'note' => $this->note];
    }
}
