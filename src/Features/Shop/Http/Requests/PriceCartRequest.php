<?php

namespace Ssdev\Headless\Features\Shop\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class PriceCartRequest extends FormRequest
{
    use ReadsCartItems;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->itemRules();
    }
}
