<?php

namespace Ssdev\Headless\Features\Shop\Criteria;

use Illuminate\Database\Eloquent\Builder;
use Ssdev\Headless\Support\Records\RecordCriteria;

final class InCategory implements RecordCriteria
{
    public function __construct(private string $slug) {}

    public function apply(Builder $query): Builder
    {
        return $query->whereHas('category', fn (Builder $category) => $category->where('slug', $this->slug));
    }
}
