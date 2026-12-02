<?php

use Concept7\StatamicDataLayerConnector\PayloadBuilder;
use Statamic\Contracts\Forms\Submission;
use Statamic\Facades\Form;

function payloadSubmission(): Submission
{
    $form = Form::make('contact')->formFields([
        'fields' => [
            [
                'handle' => 'email',
                'field' => ['type' => 'text'],
            ],
            [
                'handle' => 'gclid',
                'field' => ['type' => 'hidden'],
            ],
            [
                'handle' => 'amount',
                'field' => ['type' => 'text'],
            ],
        ],
    ]);

    $form->save();

    return $form->makeSubmission()->data([
        'email' => ' Jan@Example.com ',
        'gclid' => 'abc',
        'amount' => '25',
    ]);
}

function buildPayload(array $rows): array
{
    return PayloadBuilder::build(payloadSubmission(), [
        'event' => 'lead',
        'payload' => $rows,
    ]);
}

it('resolves mentions and fixed text', function (): void {
    expect(buildPayload([
        [
            'key' => 'email',
            'value' => '[[email]]',
        ],
        [
            'key' => 'source',
            'value' => 'gclid',
        ],
    ]))->toBe([
        'email' => ' Jan@Example.com ',
        'source' => 'gclid',
        'event' => 'lead',
    ]);
});

it('casts number rows', function (): void {
    expect(buildPayload([
        [
            'key' => 'value',
            'value' => '[[amount]]',
            'type' => 'number',
        ],
    ])['value'])->toBe(25);
});

it('drops non numeric number rows', function (): void {
    expect(buildPayload([
        [
            'key' => 'value',
            'value' => '[[email]]',
            'type' => 'number',
        ],
    ]))->not->toHaveKey('value');
});

it('hashes when enabled', function (): void {
    expect(buildPayload([
        [
            'key' => 'email',
            'value' => '[[email]]',
            'hash' => true,
        ],
    ]))->email->toBe(hash('sha256', 'jan@example.com'));
});

it('keeps empty hashed values empty', function (): void {
    expect(buildPayload([
        [
            'key' => 'phone',
            'value' => '',
            'hash' => true,
        ],
    ]))->phone->toBe('');
});

it('nests dotted keys', function (): void {
    expect(buildPayload([
        [
            'key' => 'user_data.sha256_email_address',
            'value' => '[[email]]',
            'hash' => true,
        ],
    ]))->user_data->toBe([
        'sha256_email_address' => hash('sha256', 'jan@example.com'),
    ]);
});

it('does not let a row overwrite the event name', function (): void {
    expect(buildPayload([
        [
            'key' => 'event',
            'value' => 'other',
        ],
    ]))->event->toBe('lead');
});
