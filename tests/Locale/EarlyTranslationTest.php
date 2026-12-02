<?php

use Concept7\StatamicDataLayerConnector\DatalayerConnector;
use Statamic\Facades\Form;

it('translates labels when Dutch was loaded before the addon booted', function (): void {
    $form = Form::make('contact');
    $form->save();

    expect((new DatalayerConnector)->forForm($form)->render()->toArray()['props']['labels']['add'])
        ->toBe('Event toevoegen');
});
