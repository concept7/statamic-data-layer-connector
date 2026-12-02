<?php

namespace Concept7\StatamicDataLayer;

use Statamic\Contracts\Forms\Submission;
use Statamic\Facades\Form;
use Statamic\Providers\AddonServiceProvider;

class ServiceProvider extends AddonServiceProvider
{
    protected $vite = [
        'input' => [
            'resources/js/cp.js',
        ],
        'publicDirectory' => 'resources/dist',
        'hotFile' => __DIR__.'/../resources/dist/hot',
    ];

    public function bootAddon(): void
    {
        $this->loadJsonTranslationsFrom(__DIR__.'/../lang');

        Form::addMention(
            'submission.id',
            __('Submission ID'),
            fn (Submission $submission): string => (string) $submission->id(),
        );

        Form::addMention(
            'submission.form',
            __('Form handle'),
            fn (Submission $submission): string => $submission->form()->handle(),
        );
    }
}
