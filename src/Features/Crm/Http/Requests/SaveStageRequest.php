<?php

namespace Ssdev\Headless\Features\Crm\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Ssdev\Headless\Features\Crm\Stage;
use Ssdev\Headless\Features\Crm\StageType;

final class SaveStageRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:100', $this->unusedName(...)],
            // The type of an existing stage stays, as its deals count as open, won or lost through it.
            'type' => $this->isMethod('POST') ? ['required', Rule::enum(StageType::class)] : ['prohibited'],
        ];
    }

    public function name(): string
    {
        return trim((string) $this->validated('name'));
    }

    public function type(): StageType
    {
        return StageType::from($this->validated('type'));
    }

    private function unusedName(string $attribute, mixed $value, Closure $fail): void
    {
        $taken = Stage::query()
            ->whereRaw('lower(name) = ?', [mb_strtolower(trim((string) $value))])
            ->when($this->route('stage'), fn ($query, $stage) => $query->whereKeyNot($stage))
            ->exists();

        if ($taken) {
            $fail('validation.unique')->translate();
        }
    }
}
