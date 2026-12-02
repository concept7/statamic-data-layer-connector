<?php

use Concept7\StatamicDataLayerConnector\ServiceProvider;

it('registers the addon', function (): void {
    expect(app()->getProviders(ServiceProvider::class))->not->toBeEmpty();
});
