<?php

namespace Ssdev\Headless\Support\Records;

use Illuminate\Foundation\Http\FormRequest;

/**
 * @mixin FormRequest
 */
trait ReadsWholeRecord
{
    /**
     * Every field, so an update replaces the whole record and a field left out becomes empty.
     *
     * @param  list<string>  $names
     * @return array<string, mixed>
     */
    protected function fieldsNamed(array $names): array
    {
        $fields = [];

        foreach ($names as $name) {
            $fields[$name] = $this->validated($name);
        }

        return $fields;
    }
}
