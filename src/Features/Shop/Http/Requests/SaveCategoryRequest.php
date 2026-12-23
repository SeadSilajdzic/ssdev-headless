<?php

namespace Ssdev\Headless\Features\Shop\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class SaveCategoryRequest extends FormRequest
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
        return ['name' => ['required', 'string', 'max:255']];
    }

    public function name(): string
    {
        return $this->validated('name');
    }
}
