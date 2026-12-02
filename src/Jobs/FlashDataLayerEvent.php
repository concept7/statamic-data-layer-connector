<?php

namespace Concept7\StatamicDataLayer\Jobs;

use Concept7\StatamicDataLayer\PayloadBuilder;
use Statamic\Contracts\Forms\Submission;
use Statamic\Facades\Form;
use Statamic\Facades\URL;

class FlashDataLayerEvent
{
    /**
     * @param  array{id: string, event: string, payload?: list<array{key: string, value?: ?string, type?: string, hash?: bool}>}  $connection
     */
    public function __construct(
        public Submission $submission,
        public array $connection,
    ) {}

    /**
     * Flash the event for the page view that follows the submit's redirect.
     *
     * Only a front-end submit that redirects within the site reaches such a page view: an AJAX
     * submit, a redirect to another site, or a submission finalized from the Control Panel
     * would push the event on an unrelated page instead.
     */
    public function handle(): void
    {
        $request = request();
        $redirect = (string) Form::getSubmissionRedirect($this->submission);

        if (! $request->routeIs('statamic.forms.submit') || $request->ajax() || $request->wantsJson()) {
            return;
        }

        if (filled($redirect) && URL::isExternalToApplication($redirect)) {
            return;
        }

        session()->flash(
            "datalayer.events.{$this->connection['id']}",
            PayloadBuilder::build($this->submission, $this->connection),
        );
    }
}
