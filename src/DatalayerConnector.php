<?php

namespace Concept7\StatamicDataLayerConnector;

use Concept7\StatamicDataLayerConnector\Jobs\FlashDataLayerEvent;
use Facades\Statamic\Fieldtypes\RowId;
use Statamic\Contracts\Forms\Submission;
use Statamic\Facades\Blueprint;
use Statamic\Fields\Blueprint as BlueprintContract;
use Statamic\Fields\Fields;
use Statamic\Forms\Connectors\Connector;
use Statamic\Support\VueComponent;

class DatalayerConnector extends Connector
{
    protected static $title = 'Data Layer';

    protected $developer = 'Concept7';

    protected $icon = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16M4 12h10M4 18h6"/><path d="m16 15 3 3-3 3"/></svg>';

    public function description(): ?string
    {
        return __('Push a Google Tag Manager event after this form is submitted.');
    }

    protected function job(Submission $submission, array $connection): ?object
    {
        return new FlashDataLayerEvent($submission, $connection);
    }

    /**
     * Grid sub-field rules are not derived from the blueprint, so the payload key is enforced here.
     *
     * @return array<string, list<string>>
     */
    protected function connectionRules(): array
    {
        return [
            'payload.*.key' => [
                'required',
                'string',
            ],
        ];
    }

    /**
     * Values and meta are pre-processed separately. A payload row saved without an id (written by
     * hand or in code) would get a different random id in each, and its value and type fields would
     * then render empty, so such rows get an id derived from their position first.
     *
     * @param  array<string, list<array<string, bool|string|null>>|bool|string|null>  $connection
     */
    protected function connectionFields(array $connection): Fields
    {
        $rowIdHandle = RowId::handle();

        $connection['payload'] = collect(data_get($connection, 'payload', []))
            ->map(fn (array $row, int $index): array => [
                $rowIdHandle => "row{$index}",
                ...$row,
            ])
            ->all();

        return parent::connectionFields($connection);
    }

    public function render(): VueComponent
    {
        return VueComponent::render('data-layer-connector', [
            ...$this->blueprintProps(),
            'labels' => [
                'heading' => __('Events'),
                'description' => __('Each event is pushed to the dataLayer on the first page view after the form is submitted.'),
                'add' => __('Add event'),
                'always' => __('Always push'),
                'if' => __('Push if…'),
                'deleteHeading' => __('Delete event'),
                'deleteDescription' => __('Are you sure you want to delete this event?'),
                'new' => __('New event'),
            ],
        ]);
    }

    public function blueprint(): BlueprintContract
    {
        return Blueprint::make()->setContents([
            'tabs' => [
                'main' => [
                    'sections' => [
                        [
                            'fields' => [
                                [
                                    'handle' => 'event',
                                    'field' => [
                                        'type' => 'text',
                                        'display' => __('Event name'),
                                        'instructions' => __('The name Google Tag Manager listens for in a Custom Event trigger.'),
                                        'validate' => ['required'],
                                    ],
                                ],
                                [
                                    'handle' => 'payload',
                                    'field' => [
                                        'type' => 'grid',
                                        'mode' => 'table',
                                        'display' => __('Payload'),
                                        'instructions' => __('Data sent with the event. Type @ to insert a form field or system value. A key with dots becomes a nested object. Raw values such as e-mail addresses are pushed as entered unless Hash is on.'),
                                        'add_row' => __('Add row'),
                                        'fields' => [
                                            [
                                                'handle' => 'key',
                                                'field' => [
                                                    'width' => 25,
                                                    'type' => 'text',
                                                    'display' => __('Key'),
                                                    'validate' => ['required'],
                                                ],
                                            ],
                                            [
                                                'handle' => 'value',
                                                'field' => [
                                                    'width' => 45,
                                                    'type' => 'autocomplete_editor',
                                                    'display' => __('Value'),
                                                    'markdown' => false,
                                                    'options' => $this->mentionOptions(),
                                                ],
                                            ],
                                            [
                                                'handle' => 'type',
                                                'field' => [
                                                    'width' => 18,
                                                    'type' => 'select',
                                                    'display' => __('Type'),
                                                    'default' => 'text',
                                                    'options' => [
                                                        'text' => __('Text'),
                                                        'number' => __('Number'),
                                                    ],
                                                ],
                                            ],
                                            [
                                                'handle' => 'hash',
                                                'field' => [
                                                    'width' => 12,
                                                    'type' => 'toggle',
                                                    'display' => __('Hash'),
                                                    'default' => false,
                                                ],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);
    }
}
