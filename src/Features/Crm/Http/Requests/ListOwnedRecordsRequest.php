<?php

namespace Ssdev\Headless\Features\Crm\Http\Requests;

use Ssdev\Headless\Support\Records\FilterByColumn;
use Ssdev\Headless\Support\Records\ListRecordsRequest;

/**
 * A list of records that each have an owner.
 */
abstract class ListOwnedRecordsRequest extends ListRecordsRequest
{
    // Stands for the signed-in user, so the link to "my deals" is the same for everyone.
    public const ME = 'me';

    public function rules(): array
    {
        return [...parent::rules(), 'owner' => ['nullable', 'regex:/^('.self::ME.'|\d{1,18})$/']];
    }

    public function criteria(): array
    {
        $criteria = parent::criteria();

        if ($this->filled('owner')) {
            $owner = (string) $this->validated('owner');
            $criteria[] = new FilterByColumn('owner_id', $owner === self::ME ? (int) $this->user()?->getAuthIdentifier() : (int) $owner);
        }

        return $criteria;
    }
}
