<?php

use Concept7\StatamicDatalayerConnector\DatalayerConnector;
use Concept7\StatamicDatalayerConnector\ServiceProvider;
use Statamic\Forms\Connectors\Connector;

it('registers the addon', function (): void {
    expect(app()->getProviders(ServiceProvider::class))->not->toBeEmpty();
});

it('registers the connector under the datalayer handle', function (): void {
    expect(app('statamic.extensions')[Connector::class]['datalayer'])->toBe(DatalayerConnector::class);
});

it('shows the connector as Data Layer', function (): void {
    expect(DatalayerConnector::title())->toBe('Data Layer');
});
