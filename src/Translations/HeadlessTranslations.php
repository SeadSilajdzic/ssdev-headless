<?php

namespace Ssdev\Headless\Translations;

use Illuminate\Contracts\Translation\Translator;

final class HeadlessTranslations
{
    public const SOURCE_LOCALE = 'en';

    /**
     * @param  list<string>  $skippedGroups  texts of features that are off, which no page would use
     */
    public function __construct(
        private Translator $translator,
        private string $langPath,
        private array $skippedGroups = [],
    ) {}

    /**
     * @return array<string, array<string, mixed>>
     */
    public function forLocale(string $locale): array
    {
        $translations = [];

        foreach ($this->groups() as $group) {
            $translations[$group] = array_replace_recursive(
                $this->group($group, self::SOURCE_LOCALE),
                $this->group($group, $locale),
            );
        }

        return $translations;
    }

    /**
     * @return list<string>
     */
    private function groups(): array
    {
        $files = glob($this->langPath.'/'.self::SOURCE_LOCALE.'/*.php') ?: [];

        return array_values(array_diff(array_map(fn (string $file) => basename($file, '.php'), $files), $this->skippedGroups));
    }

    /**
     * @return array<string, mixed>
     */
    private function group(string $group, string $locale): array
    {
        $lines = $this->translator->get("headless::{$group}", [], $locale);

        return is_array($lines) ? $lines : [];
    }
}
