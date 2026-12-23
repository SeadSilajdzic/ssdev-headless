<?php

namespace Ssdev\Headless\Features\Crm;

use Illuminate\Database\ConnectionInterface;

final class ContactService
{
    public function __construct(
        private ActivityRepository $activities,
        private ConnectionInterface $database,
    ) {}

    /**
     * @param  array<string, mixed>  $fields
     */
    public function create(array $fields): Contact
    {
        return Contact::query()->create($fields);
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    public function update(Contact $contact, array $fields): Contact
    {
        $contact->update($fields);

        return $contact;
    }

    public function delete(Contact $contact): void
    {
        $this->database->transaction(function () use ($contact): void {
            // Explicit, so it does not depend on the database enforcing the foreign keys.
            $contact->deals()->update(['contact_id' => null]);
            $this->activities->deleteOf($contact);
            $contact->delete();
        });
    }
}
