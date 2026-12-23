<?php

namespace Ssdev\Headless\Features\Cms\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

final class PublishEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        // Without a time it is published now; a time to come schedules it.
        return ['published_at' => ['nullable', 'date', 'after:2000-01-01', 'before:2100-01-01']];
    }

    public function publishedAt(): CarbonImmutable
    {
        return $this->filled('published_at') ? CarbonImmutable::parse($this->validated('published_at')) : CarbonImmutable::now();
    }
}
