<?php

namespace Ssdev\Headless\Features\Crm\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Ssdev\Headless\Features\Crm\ActivitySubject;
use Ssdev\Headless\Support\PageSize;

final class ListActivitiesRequest extends FormRequest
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
        return [
            'subject_type' => ['required', Rule::enum(ActivitySubject::class)],
            'subject_id' => ['required', 'integer'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.app(PageSize::class)->max()],
        ];
    }

    public function subjectType(): ActivitySubject
    {
        return ActivitySubject::from($this->validated('subject_type'));
    }

    public function subjectId(): int
    {
        return (int) $this->validated('subject_id');
    }

    public function perPage(): ?int
    {
        return $this->filled('per_page') ? (int) $this->validated('per_page') : null;
    }
}
