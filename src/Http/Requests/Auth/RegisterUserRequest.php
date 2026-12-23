<?php

namespace Ssdev\Headless\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rules\Password;
use Ssdev\Headless\Account\RegistrationField;
use Ssdev\Headless\Account\RegistrationFields;

class RegisterUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * No unique rule on the email: the validation error would reveal that the account exists.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', Password::defaults()],
            ...Arr::mapWithKeys($this->fields(), fn (RegistrationField $field) => [$field->name => $field->rules]),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return Arr::mapWithKeys($this->fields(), fn (RegistrationField $field) => [$field->name => mb_strtolower($field->label)]);
    }

    /**
     * @return list<RegistrationField>
     */
    private function fields(): array
    {
        return app(RegistrationFields::class)->all();
    }

    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        if (is_string($email)) {
            $this->merge(['email' => mb_strtolower(trim($email))]);
        }
    }
}
