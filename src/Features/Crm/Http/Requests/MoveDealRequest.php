<?php

namespace Ssdev\Headless\Features\Crm\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Ssdev\Headless\Features\Crm\Rules\ExistingRecord;
use Ssdev\Headless\Features\Crm\Stage;

final class MoveDealRequest extends FormRequest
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
        return ['stage_id' => ['required', new ExistingRecord(Stage::class)]];
    }

    public function stageId(): int
    {
        return (int) $this->validated('stage_id');
    }
}
