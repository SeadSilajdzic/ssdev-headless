<?php

namespace Ssdev\Headless\Account;

final readonly class RegistrationField
{
    /**
     * @param  list<mixed>  $rules
     */
    public function __construct(
        public string $name,
        public string $label,
        public string $type,
        public array $rules,
    ) {}

    /**
     * @return array{name: string, label: string, type: string, required: bool}
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'label' => $this->label,
            'type' => $this->type,
            'required' => in_array('required', $this->rules, true),
        ];
    }
}
