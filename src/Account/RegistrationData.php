<?php

namespace Ssdev\Headless\Account;

use Illuminate\Support\Arr;
use Ssdev\Headless\Http\Requests\Auth\RegisterUserRequest;

final readonly class RegistrationData
{
    /**
     * @param  array<string, mixed>  $extra  values of the application's own fields
     */
    public function __construct(
        public string $name,
        public string $email,
        #[\SensitiveParameter]
        public string $password,
        public array $extra = [],
    ) {}

    public static function fromRequest(RegisterUserRequest $request): self
    {
        $data = $request->validated();

        return new self($data['name'], $data['email'], $data['password'], Arr::except($data, ['name', 'email', 'password']));
    }
}
