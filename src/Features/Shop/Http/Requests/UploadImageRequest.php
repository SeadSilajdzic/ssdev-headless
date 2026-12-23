<?php

namespace Ssdev\Headless\Features\Shop\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Ssdev\Headless\Features\Shop\ProductImages;

final class UploadImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(ProductImages $images): array
    {
        return ['image' => $images->rules()];
    }
}
