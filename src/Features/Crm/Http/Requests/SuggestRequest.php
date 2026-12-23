<?php

namespace Ssdev\Headless\Features\Crm\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class SuggestRequest extends FormRequest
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
        return ['search' => ['nullable', 'string', 'max:100']];
    }

    public function search(): string
    {
        return (string) $this->validated('search');
    }
}
