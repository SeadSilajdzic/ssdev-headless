<?php

namespace Ssdev\Headless\Features\Shop\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Ssdev\Headless\Features\Shop\ProductImages;

final class UploadImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * File::image() excludes SVG and checks the real content type; the dimensions rule reads the image itself.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $images = app(ProductImages::class);

        return [
            'image' => [
                'required',
                File::image()->types($images->mimes())->max($images->maxKilobytes()),
                Rule::dimensions()->maxWidth($images->maxDimension())->maxHeight($images->maxDimension()),
            ],
        ];
    }
}
