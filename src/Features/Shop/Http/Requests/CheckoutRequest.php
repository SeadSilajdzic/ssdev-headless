<?php

namespace Ssdev\Headless\Features\Shop\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Ssdev\Headless\Features\Shop\CustomerAddress;
use Ssdev\Headless\Features\Shop\Payments\PaymentMethod;
use Ssdev\Headless\Features\Shop\Payments\PaymentMethods;
use Ssdev\Headless\Features\Shop\ShippingMethod;
use Ssdev\Headless\Features\Shop\ShippingMethodRepository;

/**
 * An order by a customer, who needs no account.
 */
class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['required', 'string', 'max:255'],
            'postal_code' => ['required', 'string', 'max:20'],
            'city' => ['required', 'string', 'max:255'],
            'country' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
            'shipping_method_id' => ['required', 'integer', $this->offeredShipping(...)],
            'payment_method' => ['required', 'string', $this->offeredPayment(...)],
            // The amount the customer saw; when it no longer holds, the order is refused.
            'total' => ['nullable', 'numeric', 'decimal:0,2'],
        ];
    }

    public function address(): CustomerAddress
    {
        return new CustomerAddress(
            $this->validated('name'),
            $this->validated('email'),
            $this->validated('phone'),
            $this->validated('address'),
            $this->validated('postal_code'),
            $this->validated('city'),
            $this->validated('country'),
            $this->validated('note'),
        );
    }

    public function shipping(ShippingMethodRepository $methods): ShippingMethod
    {
        return $methods->findActiveOrFail((int) $this->validated('shipping_method_id'));
    }

    public function payment(PaymentMethods $methods): PaymentMethod
    {
        return $methods->findAvailable($this->validated('payment_method')) ?? abort(422);
    }

    public function expectedTotal(): ?string
    {
        return $this->filled('total') ? (string) $this->validated('total') : null;
    }

    private function offeredShipping(string $attribute, mixed $value, Closure $fail): void
    {
        if (app(ShippingMethodRepository::class)->active()->doesntContain('id', (int) $value)) {
            $fail('validation.exists')->translate();
        }
    }

    private function offeredPayment(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || app(PaymentMethods::class)->findAvailable($value) === null) {
            $fail('validation.exists')->translate();
        }
    }
}
