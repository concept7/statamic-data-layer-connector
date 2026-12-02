<?php

namespace Tests;

class DutchTestCase extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('app.locale', 'nl');
        $app->booting(fn () => __('Save'));
    }
}
