<?php

use Illuminate\Support\Facades\Route;

use function Pest\Laravel\get;

it('has no setup page outside the local environment', function () {
    expect(Route::has('headless.setup'))->toBeFalse();

    get('/ssdev-headless')->assertNotFound();
});
