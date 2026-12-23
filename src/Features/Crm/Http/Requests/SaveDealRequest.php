<?php

namespace Ssdev\Headless\Features\Crm\Http\Requests;

use Ssdev\Headless\Features\Crm\Company;
use Ssdev\Headless\Features\Crm\Contact;
use Ssdev\Headless\Features\Crm\Deal;
use Ssdev\Headless\Features\Crm\Stage;
use Ssdev\Headless\Permissions\ActiveMembers;
use Ssdev\Headless\Support\Records\ExistingRecord;

final class SaveDealRequest extends SaveRecordRequest
{
    private const MAX_AMOUNT = 9999999999999;

    /**
     * @return array<string, mixed>
     */
    public function rules(ActiveMembers $members): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:'.self::MAX_AMOUNT],
            'expected_close_on' => ['nullable', 'date_format:Y-m-d'],
            'contact_id' => ['nullable', new ExistingRecord(Contact::class)],
            'company_id' => ['nullable', new ExistingRecord(Company::class)],
            'stage_id' => ['nullable', new ExistingRecord(Stage::class)],
            'owner_id' => $this->ownerRules($members),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function fields(): array
    {
        return [
            ...$this->fieldsNamed(['title', 'expected_close_on', 'contact_id', 'company_id', 'owner_id']),
            'amount' => $this->validated('amount') ?? 0,
        ];
    }

    /**
     * Only a new deal takes it; an existing one is moved, which records the change.
     */
    public function stageId(): ?int
    {
        return $this->filled('stage_id') ? (int) $this->validated('stage_id') : null;
    }

    protected function currentOwner(): ?int
    {
        $id = $this->route('deal');

        return $id === null ? null : Deal::query()->find($id)?->owner_id;
    }
}
