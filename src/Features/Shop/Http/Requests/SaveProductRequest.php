<?php

namespace Ssdev\Headless\Features\Shop\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Ssdev\Headless\Features\Shop\Category;
use Ssdev\Headless\Features\Shop\Product;
use Ssdev\Headless\Features\Shop\Variant;
use Ssdev\Headless\Support\Records\ExistingRecord;
use Ssdev\Headless\Support\Records\ReadsWholeRecord;

final class SaveProductRequest extends FormRequest
{
    use ReadsWholeRecord;

    private const MAX_VARIANTS = 100;

    private const MAX_STOCK = 1000000000;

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
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:200', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/'],
            'category_id' => ['nullable', new ExistingRecord(Category::class)],
            'description' => ['nullable', 'string', 'max:20000'],
            'is_active' => ['nullable', 'boolean'],
            'variants' => ['required', 'array', 'min:1', 'max:'.self::MAX_VARIANTS],
            'variants.*' => ['array'],
            'variants.*.id' => ['nullable', 'integer', 'distinct', $this->belongsToProduct(...)],
            // Customers choose by name, so with several variants each needs one.
            'variants.*.name' => [count((array) $this->input('variants')) > 1 ? 'required' : 'nullable', 'string', 'max:255', 'distinct:ignore_case'],
            'variants.*.sku' => ['nullable', 'string', 'max:100'],
            'variants.*.price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:'.SaveShippingMethodRequest::MAX_AMOUNT],
            // Left out it stays as it is, so saving a product does not undo what was sold in the meantime.
            'variants.*.stock' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_STOCK],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function fields(): array
    {
        return [...$this->fieldsNamed(['name', 'slug', 'category_id', 'description']), 'is_active' => $this->boolean('is_active', true)];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function variants(): array
    {
        return array_values(array_map(function (array $variant): array {
            $fields = ['id' => $variant['id'] ?? null, 'name' => $variant['name'] ?? null, 'sku' => $variant['sku'] ?? null, 'price' => $variant['price']];

            return array_key_exists('stock', $variant) ? [...$fields, 'stock' => $variant['stock']] : $fields;
        }, $this->validated('variants')));
    }

    private function belongsToProduct(string $attribute, mixed $value, Closure $fail): void
    {
        $product = $this->route('product');

        if ($product === null || ! Variant::query()->whereKey((int) $value)->whereIn('product_id', Product::query()->whereKey($product)->select('id'))->exists()) {
            $fail('validation.exists')->translate();
        }
    }
}
