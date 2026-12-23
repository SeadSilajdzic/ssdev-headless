<?php

namespace Ssdev\Headless\Support\Records;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Ssdev\Headless\Support\PageSize;

/**
 * What every list of records has in common: search, an order and a page size.
 */
abstract class ListRecordsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return list<string>
     */
    abstract protected function searchColumns(): array;

    /**
     * The first one is the default order.
     *
     * @return list<string>
     */
    abstract protected function sortColumns(): array;

    protected function defaultDirection(): string
    {
        return SortRecords::ASCENDING;
    }

    /**
     * @return array<string, mixed> rules of the filters only this list has
     */
    protected function filterRules(): array
    {
        return [];
    }

    /**
     * @return list<RecordCriteria>
     */
    protected function filterCriteria(): array
    {
        return [];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in($this->sortColumns())],
            'direction' => ['nullable', Rule::in(SortRecords::DIRECTIONS)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.app(PageSize::class)->max()],
            ...$this->filterRules(),
        ];
    }

    /**
     * @return list<RecordCriteria>
     */
    public function criteria(): array
    {
        $criteria = $this->filterCriteria();

        if ($this->filled('search')) {
            $criteria[] = new SearchRecords((string) $this->validated('search'), $this->searchColumns());
        }

        return $criteria;
    }

    public function order(): SortRecords
    {
        return new SortRecords($this->validated('sort') ?? $this->sortColumns()[0], $this->validated('direction') ?? $this->defaultDirection());
    }

    public function perPage(): ?int
    {
        return $this->filled('per_page') ? (int) $this->validated('per_page') : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        $filters = [];

        foreach (array_keys($this->rules()) as $key) {
            $filters[$key] = $this->filled($key) ? $this->validated($key) : null;
        }

        return [...$filters, 'per_page' => $this->perPage()];
    }

    /**
     * @param  array<string, string>  $columns  filter name => column
     * @return list<FilterByColumn>
     */
    protected function columnFilters(array $columns): array
    {
        $criteria = [];

        foreach ($columns as $filter => $column) {
            if ($this->filled($filter)) {
                $criteria[] = new FilterByColumn($column, (int) $this->validated($filter));
            }
        }

        return $criteria;
    }
}
