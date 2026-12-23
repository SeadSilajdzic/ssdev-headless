<?php

use Ssdev\Headless\Translations\HeadlessTranslations;

it('returns every package translation group for the locale', function () {
    expect(app(HeadlessTranslations::class)->forLocale('en'))->toHaveKeys(['common', 'navigation', 'errors']);
});

it('leaves out the texts of features that are off', function () {
    expect(app(HeadlessTranslations::class)->forLocale('en'))->not->toHaveKey('crm')->not->toHaveKey('booking')->not->toHaveKey('shop')->not->toHaveKey('cms');
});

it('falls back to english for keys missing in the requested locale', function () {
    app('translator')->addLines(['common.actions.save' => 'Save-XX'], 'xx', 'headless');

    $translations = app(HeadlessTranslations::class)->forLocale('xx');

    expect($translations['common']['actions']['save'])->toBe('Save-XX')
        ->and($translations['common']['actions']['cancel'])->toBe('Cancel');
});
