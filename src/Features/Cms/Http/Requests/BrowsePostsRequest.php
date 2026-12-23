<?php

namespace Ssdev\Headless\Features\Cms\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Ssdev\Headless\Support\PageSize;

/**
 * The blog as visitors see it, who need no account.
 */
final class BrowsePostsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(PageSize $pageSize): array
    {
        return ['per_page' => ['nullable', 'integer', 'min:1', 'max:'.$pageSize->max()]];
    }

    public function perPage(): ?int
    {
        return $this->filled('per_page') ? (int) $this->validated('per_page') : null;
    }
}
