<?php

use Concept7\StatamicDatalayerConnector\DatalayerConnector;
use Statamic\Facades\Form;

function renderedConnector(): array
{
    $form = Form::make('contact')->formFields([
        'fields' => [
            [
                'handle' => 'email',
                'field' => ['type' => 'text'],
            ],
        ],
    ]);

    $form->save();

    return (new DatalayerConnector)
        ->forForm($form)
        ->render()
        ->toArray();
}

it('renders the data-layer-connector component', function (): void {
    expect(renderedConnector())
        ->name->toBe('data-layer-connector')
        ->props->toHaveKeys([
            'blueprint',
            'meta',
            'defaults',
            'labels',
        ]);
});

it('translates the connector labels to Dutch', function (): void {
    app()->setLocale('nl');

    expect(renderedConnector()['props']['labels'])
        ->add->toBe('Event toevoegen')
        ->always->toBe('Altijd pushen');
});
