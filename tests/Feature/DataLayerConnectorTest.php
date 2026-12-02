<?php

use Concept7\StatamicDataLayerConnector\DatalayerConnector;
use Facades\Statamic\Console\Processes\Composer;
use Illuminate\Support\Facades\Validator;
use Statamic\Contracts\Forms\Form as FormContract;
use Statamic\Facades\Form;
use Statamic\Facades\Site;
use Statamic\Facades\URL;

function connectedForm(array $connections): FormContract
{
    $form = Form::make('contact')
        ->honeypot('winnie')
        ->formFields([
            'fields' => [
                [
                    'handle' => 'email',
                    'field' => ['type' => 'text'],
                ],
                [
                    'handle' => 'gclid',
                    'field' => ['type' => 'hidden'],
                ],
            ],
        ])
        ->connections(['datalayer' => $connections]);

    $form->save();

    return $form;
}

function leadConnection(array $overrides = []): array
{
    return [
        'id' => 'lead1234',
        'event' => 'lead',
        'payload' => [
            [
                'key' => 'gclid',
                'value' => '[[gclid]]',
            ],
        ],
        ...$overrides,
    ];
}

function submitContact(array $data = [], array $headers = []): void
{
    test()->withHeaders($headers)->post(route('statamic.forms.submit', 'contact'), [
        'email' => 'jan@example.com',
        'gclid' => 'abc',
        ...$data,
    ]);
}

it('flashes the event after a redirecting submit', function (): void {
    connectedForm([leadConnection()]);

    submitContact();

    expect(session('datalayer.events.lead1234.event'))->toBe('lead');
});

it('resolves a hidden field as mention', function (): void {
    connectedForm([leadConnection()]);

    submitContact();

    expect(session('datalayer.events.lead1234.gclid'))->toBe('abc');
});

it('resolves the system mentions', function (): void {
    $form = connectedForm([
        leadConnection([
            'payload' => [
                [
                    'key' => 'submission_id',
                    'value' => '[[submission.id]]',
                ],
                [
                    'key' => 'form',
                    'value' => '[[submission.form]]',
                ],
            ],
        ]),
    ]);

    submitContact();

    expect(session('datalayer.events.lead1234'))
        ->submission_id->toBe((string) $form->submissions()->first()->id())
        ->form->toBe('contact');
});

it('skips disabled and condition-failing connections', function (): void {
    connectedForm([
        leadConnection(['enabled' => false]),
        leadConnection([
            'id' => 'cond1234',
            'conditions' => [
                [
                    'field' => 'email',
                    'operator' => 'equals',
                    'value' => 'other@example.com',
                ],
            ],
        ]),
    ]);

    submitContact();

    expect(session('datalayer.events'))->toBeNull();
});

it('skips ajax submits', function (): void {
    connectedForm([leadConnection()]);

    submitContact(headers: ['X-Requested-With' => 'XMLHttpRequest']);

    expect(session('datalayer.events'))->toBeNull();
});

it('skips external submission redirects', function (): void {
    connectedForm([leadConnection()]);
    Form::redirect('contact', fn (): string => 'https://external.test');

    submitContact();

    expect(session('datalayer.events'))->toBeNull();
});

it('does not flash when finalized outside the submit route', function (): void {
    $form = connectedForm([leadConnection()]);

    $form->makeSubmission()
        ->data(['gclid' => 'abc'])
        ->asPartial()
        ->finalize();

    expect(session('datalayer.events'))->toBeNull();
});

it('skips honeypot submissions', function (): void {
    connectedForm([leadConnection()]);

    submitContact(['winnie' => 'bot']);

    expect(session('datalayer.events'))->toBeNull();
});

it('offers form fields and system values in the value picker', function (): void {
    $form = connectedForm([leadConnection()]);

    $options = (new DatalayerConnector)
        ->forForm($form)
        ->blueprint()
        ->field('payload')
        ->config()['fields'][1]['field']['options'];

    expect($options)->toHaveKeys([
        'gclid',
        'submission.id',
        'submission.form',
    ]);
});

it('gives the value column the most room in the payload table', function (): void {
    $form = connectedForm([leadConnection()]);

    $widths = collect(
        (new DatalayerConnector)
            ->forForm($form)
            ->blueprint()
            ->field('payload')
            ->config()['fields']
    )->mapWithKeys(fn (array $field): array => [$field['handle'] => $field['field']['width']]);

    expect($widths->sum())->toBe(100)
        ->and($widths->sort()->keys()->last())->toBe('value');
});

it('flashes the event when the form redirects to a thank-you page', function (): void {
    connectedForm([leadConnection()]);

    test()->post(route('statamic.forms.submit', 'contact'), [
        'email' => 'jan@example.com',
        'gclid' => 'abc',
        '_redirect' => '/thanks',
    ])->assertRedirect('/thanks');

    expect(session('datalayer.events.lead1234.event'))->toBe('lead');
});

it('flashes the event when an external redirect param sends the visitor back to the form', function (): void {
    connectedForm([leadConnection()]);

    test()->from('/contact')->post(route('statamic.forms.submit', 'contact'), [
        'email' => 'jan@example.com',
        'gclid' => 'abc',
        '_redirect' => 'https://external.test',
    ])->assertRedirect('/contact');

    expect(session('datalayer.events.lead1234.event'))->toBe('lead');
});

it('skips a redirect to another site of a multisite', function (): void {
    Site::setSites([
        'default' => [
            'name' => 'English',
            'url' => 'http://localhost/',
            'locale' => 'en_US',
        ],
        'german' => [
            'name' => 'German',
            'url' => 'http://german.test/',
            'locale' => 'de_DE',
        ],
    ]);
    URL::clearUrlCache();
    connectedForm([leadConnection()]);
    Form::redirect('contact', fn (): string => 'http://german.test/danke');

    submitContact();

    expect(session('datalayer.events'))->toBeNull();
});

function multiPageForm(): void
{
    Form::make('contact')
        ->formFields([
            'pages' => [
                [
                    'id' => 'contact_details',
                    'sections' => [
                        [
                            'fields' => [
                                [
                                    'handle' => 'email',
                                    'field' => ['type' => 'text'],
                                ],
                            ],
                        ],
                    ],
                ],
                [
                    'id' => 'tracking',
                    'sections' => [
                        [
                            'fields' => [
                                [
                                    'handle' => 'gclid',
                                    'field' => ['type' => 'hidden'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ])
        ->connections([
            'datalayer' => [
                leadConnection([
                    'payload' => [
                        [
                            'key' => 'email',
                            'value' => '[[email]]',
                        ],
                        [
                            'key' => 'gclid',
                            'value' => '[[gclid]]',
                        ],
                    ],
                ]),
            ],
        ])
        ->save();
}

it('flashes the event only after the last page of a multi-page form', function (): void {
    Composer::shouldReceive('isInstalled')
        ->andReturnUsing(fn (string $package): bool => $package === 'statamic/forms-pro');

    multiPageForm();

    test()->from('/contact')->post(route('statamic.forms.submit', 'contact'), [
        '_page' => 'contact_details',
        'email' => 'jan@example.com',
    ])->assertRedirect('/contact?page=tracking');

    expect(session('datalayer.events'))->toBeNull();

    test()->from('/contact?page=tracking')->post(route('statamic.forms.submit', 'contact'), [
        '_page' => 'tracking',
        'gclid' => 'abc',
    ])->assertRedirect('/contact');

    expect(session('datalayer.events.lead1234'))->toBe([
        'email' => 'jan@example.com',
        'gclid' => 'abc',
        'event' => 'lead',
    ]);
});

it('treats a multi-page form as one page without Forms Pro', function (): void {
    Composer::shouldReceive('isInstalled')
        ->andReturnUsing(fn (string $package): bool => false);

    multiPageForm();

    test()->from('/contact')->post(route('statamic.forms.submit', 'contact'), [
        '_page' => 'contact_details',
        'email' => 'jan@example.com',
        'gclid' => 'abc',
    ])->assertRedirect('/contact');

    expect(session('datalayer.events.lead1234'))->toBe([
        'email' => 'jan@example.com',
        'gclid' => 'abc',
        'event' => 'lead',
    ]);
});

it('rejects a payload row without a key', function (): void {
    $form = connectedForm([leadConnection()]);

    $rules = (new DatalayerConnector)
        ->forForm($form)
        ->rules();

    $connections = [
        leadConnection([
            'payload' => [
                [
                    'key' => '',
                    'value' => '[[gclid]]',
                ],
            ],
        ]),
    ];

    expect(Validator::make($connections, $rules)->errors()->keys())->toContain('0.payload.0.key');
});

it('gives payload rows without an id the same id in values and meta', function (): void {
    $connector = (new DatalayerConnector)->forForm(connectedForm([leadConnection()]));

    $valueRowIds = collect($connector->preProcess($connector->connections())[0]['payload'])->pluck('_id');
    $metaRowIds = array_keys($connector->render()->toArray()['props']['meta']['lead1234']['payload']['existing']);

    expect($valueRowIds->all())->toBe($metaRowIds);
});
