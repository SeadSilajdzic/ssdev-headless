<?php

namespace Ssdev\Headless\Features\Booking\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Ssdev\Headless\Features\Booking\BookingPermission;
use Ssdev\Headless\Features\Booking\Provider;
use Ssdev\Headless\Features\Booking\Service;
use Ssdev\Headless\Permissions\ActiveMembers;
use Ssdev\Headless\Support\Records\AssignableMember;
use Ssdev\Headless\Support\Records\ExistingRecord;
use Ssdev\Headless\Support\Records\ReadsWholeRecord;

final class SaveProviderRequest extends FormRequest
{
    use ReadsWholeRecord;

    private const MAX_STRETCHES = 50;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(ActiveMembers $members): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'user_id' => ['nullable', new AssignableMember($members, BookingPermission::View, $this->user(), $this->currentUser())],
            'is_active' => ['nullable', 'boolean'],
            'services' => ['nullable', 'array', 'max:200'],
            'services.*' => ['distinct', new ExistingRecord(Service::class)],
            'hours' => ['bail', 'nullable', 'array', 'max:'.self::MAX_STRETCHES, $this->withoutOverlaps(...)],
            'hours.*.weekday' => ['required', 'integer', 'between:1,7'],
            'hours.*.starts_at' => ['required', 'date_format:H:i'],
            'hours.*.ends_at' => ['required', 'date_format:H:i', 'after:hours.*.starts_at'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function fields(): array
    {
        return [...$this->fieldsNamed(['name', 'user_id']), 'is_active' => $this->boolean('is_active', true)];
    }

    /**
     * @return list<int>
     */
    public function serviceIds(): array
    {
        return array_values(array_map(intval(...), $this->validated('services') ?? []));
    }

    /**
     * @return list<array{weekday: int, starts_at: string, ends_at: string}>
     */
    public function hours(): array
    {
        return array_values(array_map(
            fn (array $hours) => ['weekday' => (int) $hours['weekday'], 'starts_at' => $hours['starts_at'], 'ends_at' => $hours['ends_at']],
            $this->validated('hours') ?? [],
        ));
    }

    private function currentUser(): ?int
    {
        $id = $this->route('provider');

        return $id === null ? null : Provider::query()->find($id)?->user_id;
    }

    private function withoutOverlaps(string $attribute, mixed $value, Closure $fail): void
    {
        // Runs before the rules of each entry, which report what is missing or malformed.
        $byWeekday = collect((array) $value)
            ->filter(fn (mixed $hours) => is_array($hours) && is_scalar($hours['weekday'] ?? null) && is_string($hours['starts_at'] ?? null) && is_string($hours['ends_at'] ?? null))
            ->sortBy('starts_at')
            ->groupBy('weekday');

        foreach ($byWeekday as $stretches) {
            $previousEnd = '';

            foreach ($stretches as $stretch) {
                if ($stretch['starts_at'] < $previousEnd) {
                    $fail('headless::booking.providers.errors.overlapping_hours')->translate();

                    return;
                }

                $previousEnd = $stretch['ends_at'];
            }
        }
    }
}
