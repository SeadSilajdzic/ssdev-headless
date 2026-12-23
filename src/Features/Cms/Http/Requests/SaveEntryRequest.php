<?php

namespace Ssdev\Headless\Features\Cms\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Ssdev\Headless\Features\Cms\Media;
use Ssdev\Headless\Support\Records\ExistingRecord;
use Ssdev\Headless\Support\Records\ReadsWholeRecord;

final class SaveEntryRequest extends FormRequest
{
    use ReadsWholeRecord;

    private const MAX_BODY = 200000;

    private const MAX_POSITION = 1000;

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
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:200', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string', 'max:'.self::MAX_BODY],
            'cover_id' => ['nullable', new ExistingRecord(Media::class)],
            'menu_position' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_POSITION],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function fields(): array
    {
        return $this->fieldsNamed(['title', 'slug', 'excerpt', 'body', 'cover_id', 'menu_position']);
    }
}
