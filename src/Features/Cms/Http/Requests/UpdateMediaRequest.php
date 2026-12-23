<?php

namespace Ssdev\Headless\Features\Cms\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateMediaRequest extends FormRequest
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
        return ['alt' => ['nullable', 'string', 'max:255']];
    }

    public function alt(): ?string
    {
        return $this->validated('alt');
    }
}
