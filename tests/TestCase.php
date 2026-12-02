<?php

namespace Tests;

use Concept7\StatamicDataLayerConnector\ServiceProvider;
use Statamic\Testing\AddonTestCase;
use Statamic\Testing\Concerns\PreventsSavingStacheItemsToDisk;

abstract class TestCase extends AddonTestCase
{
    use PreventsSavingStacheItemsToDisk;

    protected string $addonServiceProvider = ServiceProvider::class;

    protected $fakeStacheDirectory = __DIR__.'/__fixtures__/dev-null';
}
