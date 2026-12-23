<?php

namespace Ssdev\Headless\Features\Cms\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Ssdev\Headless\Features\Cms\MediaLibrary;

final class UploadMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(MediaLibrary $library): array
    {
        return ['image' => $library->rules(), 'alt' => ['nullable', 'string', 'max:255']];
    }
}
