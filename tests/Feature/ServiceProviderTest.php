<?php

use Concept7\StatamicDataLayer\ServiceProvider;

it('registers the addon', function (): void {
    expect(app()->getProviders(ServiceProvider::class))->not->toBeEmpty();
});
