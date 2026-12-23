<?php

namespace Ssdev\Headless\Account;

use Illuminate\Contracts\Config\Repository;
use LogicException;

/**
 * The application's own sign-up fields from headless.registration.fields, each saved to the users column of its name.
 */
final class RegistrationFields
{
    private const BUILT_IN = ['name', 'email', 'password'];

    private const DEFAULT_TYPE = 'text';

    private const DEFAULT_RULES = ['nullable', 'string', 'max:255'];

    public function __construct(private Repository $config) {}

    /**
     * @return list<RegistrationField>
     */
    public function all(): array
    {
        $fields = [];

        foreach ((array) $this->config->get('headless.registration.fields', []) as $name => $options) {
            if (! is_string($name) || ! is_array($options) || in_array($name, self::BUILT_IN, true)) {
                throw new LogicException("headless.registration.fields must map a users column other than name, email and password to its options; check [{$name}].");
            }

            $rules = $options['rules'] ?? self::DEFAULT_RULES;

            $fields[] = new RegistrationField(
                $name,
                __($options['label'] ?? str($name)->headline()->toString()),
                $options['type'] ?? self::DEFAULT_TYPE,
                is_string($rules) ? explode('|', $rules) : array_values($rules),
            );
        }

        return $fields;
    }
}
