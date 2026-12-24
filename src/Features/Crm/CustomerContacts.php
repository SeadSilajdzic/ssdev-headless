<?php

namespace Ssdev\Headless\Features\Crm;

final class CustomerContacts
{
    public function __construct(
        private ContactRepository $contacts,
        private ContactService $service,
    ) {}

    /**
     * Never changes a contact that exists: anyone can type someone else's email into a public form.
     */
    public function add(string $name, ?string $email, ?string $phone): void
    {
        if ($this->isUnreachable($email, $phone) || $this->isKnown($email, $phone)) {
            return;
        }

        $this->service->create(['name' => $name, 'email' => $email, 'phone' => $phone]);
    }

    /**
     * A bare name would add the same person again with every booking.
     */
    private function isUnreachable(?string $email, ?string $phone): bool
    {
        return $email === null && $phone === null;
    }

    private function isKnown(?string $email, ?string $phone): bool
    {
        // People may share a phone, so it decides only when there is no email.
        return $email !== null ? $this->contacts->hasEmail($email) : $this->contacts->hasPhone((string) $phone);
    }
}
