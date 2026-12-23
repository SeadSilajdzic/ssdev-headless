<?php

namespace Ssdev\Headless\Features\Crm\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Ssdev\Headless\Features\Crm\Criteria\FilterTasksByStatus;
use Ssdev\Headless\Features\Crm\TaskStatus;
use Ssdev\Headless\Support\PageSize;
use Ssdev\Headless\Support\Records\FilterByColumn;
use Ssdev\Headless\Support\Records\RecordCriteria;
use Ssdev\Headless\Support\Records\SortRecords;

/**
 * Your own open tasks unless asked otherwise.
 */
final class ListTasksRequest extends FormRequest
{
    public const EVERYONE = 'all';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'assignee' => ['nullable', 'regex:/^('.ListOwnedRecordsRequest::ME.'|'.self::EVERYONE.'|\d{1,18})$/'],
            'status' => ['nullable', Rule::enum(TaskStatus::class)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.app(PageSize::class)->max()],
        ];
    }

    /**
     * @return list<RecordCriteria>
     */
    public function criteria(): array
    {
        $status = $this->status();
        $criteria = [
            new FilterTasksByStatus($status),
            $status === TaskStatus::Open ? new SortRecords('due_on') : new SortRecords('completed_at', SortRecords::DESCENDING),
        ];

        if ($this->assignee() === self::EVERYONE) {
            return $criteria;
        }

        $assignee = $this->assignee() === ListOwnedRecordsRequest::ME ? $this->user()?->getAuthIdentifier() : $this->assignee();

        return [...$criteria, new FilterByColumn('assignee_id', (int) $assignee)];
    }

    public function perPage(): ?int
    {
        return $this->filled('per_page') ? (int) $this->validated('per_page') : null;
    }

    /**
     * @return array{assignee: string, status: string, per_page: ?int}
     */
    public function filters(): array
    {
        return ['assignee' => $this->assignee(), 'status' => $this->status()->value, 'per_page' => $this->perPage()];
    }

    private function assignee(): string
    {
        return (string) ($this->validated('assignee') ?? ListOwnedRecordsRequest::ME);
    }

    private function status(): TaskStatus
    {
        return TaskStatus::from($this->validated('status') ?? TaskStatus::Open->value);
    }
}
