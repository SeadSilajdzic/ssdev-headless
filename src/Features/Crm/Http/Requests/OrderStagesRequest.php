<?php

namespace Ssdev\Headless\Features\Crm\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class OrderStagesRequest extends FormRequest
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
            'stages' => ['required', 'array', 'list', 'max:100'],
            'stages.*' => ['integer', 'distinct'],
        ];
    }

    /**
     * @return list<int>
     */
    public function stageIds(): array
    {
        return array_values(array_map(intval(...), $this->validated('stages')));
    }
}
