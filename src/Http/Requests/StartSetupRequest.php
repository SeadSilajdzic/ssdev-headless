<?php

namespace Ssdev\Headless\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Ssdev\Headless\Features\FeatureModule;
use Ssdev\Headless\Features\FeatureRegistry;

final class StartSetupRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(FeatureRegistry $registry): array
    {
        return [
            'features' => ['present', 'array', 'list'],
            'features.*' => ['string', 'distinct', Rule::in(array_map(fn (FeatureModule $module) => $module->key(), $registry->available()))],
            'replace_files' => ['required', 'boolean'],
        ];
    }

    /**
     * @return list<string>
     */
    public function features(): array
    {
        return $this->validated('features');
    }
}
