<?php

namespace Ssdev\Headless\Features\Crm;

use Illuminate\Database\ConnectionInterface;

final class CompanyService
{
    public function __construct(
        private ActivityRepository $activities,
        private ConnectionInterface $database,
    ) {}

    /**
     * @param  array<string, mixed>  $fields
     */
    public function create(array $fields): Company
    {
        return Company::query()->create($fields);
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    public function update(Company $company, array $fields): Company
    {
        $company->update($fields);

        return $company;
    }

    public function delete(Company $company): void
    {
        $this->database->transaction(function () use ($company): void {
            // Explicit, so it does not depend on the database enforcing the foreign keys.
            $company->contacts()->update(['company_id' => null]);
            $company->deals()->update(['company_id' => null]);
            $this->activities->deleteOf($company);
            $company->delete();
        });
    }
}
