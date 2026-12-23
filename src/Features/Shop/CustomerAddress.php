<?php

namespace Ssdev\Headless\Features\Shop;

final class CustomerAddress
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly ?string $phone,
        public readonly string $address,
        public readonly string $postalCode,
        public readonly string $city,
        public readonly string $country,
        public readonly ?string $note,
    ) {}

    /**
     * @return array<string, ?string>
     */
    public function toColumns(): array
    {
        return [
            'customer_name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'postal_code' => $this->postalCode,
            'city' => $this->city,
            'country' => $this->country,
            'note' => $this->note,
        ];
    }
}
