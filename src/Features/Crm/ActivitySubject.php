<?php

namespace Ssdev\Headless\Features\Crm;

use Illuminate\Database\Eloquent\Model;

enum ActivitySubject: string
{
    case Company = 'company';
    case Contact = 'contact';
    case Deal = 'deal';

    private const MORPH_PREFIX = 'crm_';

    /**
     * @return class-string<Company|Contact|Deal>
     */
    public function model(): string
    {
        return match ($this) {
            self::Company => Company::class,
            self::Contact => Contact::class,
            self::Deal => Deal::class,
        };
    }

    public function morphKey(): string
    {
        return self::MORPH_PREFIX.$this->value;
    }

    public static function fromMorphKey(string $key): self
    {
        return self::from(substr($key, strlen(self::MORPH_PREFIX)));
    }

    /**
     * @return array<string, class-string<Model>>
     */
    public static function morphMap(): array
    {
        $map = [];

        foreach (self::cases() as $subject) {
            $map[$subject->morphKey()] = $subject->model();
        }

        return $map;
    }
}
