<?php

namespace Concept7\StatamicDataLayer\Tags;

use Statamic\Tags\Tags;

class DataLayer extends Tags
{
    protected static $handle = 'datalayer';

    /**
     * The {{ datalayer }} tag.
     *
     * Renders one dataLayer push per event the DataLayer connector flashed on the submit, so
     * only the first page view after the submit's redirect gets them. Place it inside
     * {{ nocache }}, after the Google Tag Manager or consent snippet.
     */
    public function index(): string
    {
        return collect(session('datalayer.events', []))
            ->map(fn (array $event): string => sprintf(
                "<script>\n    window.dataLayer = window.dataLayer || [];\n    window.dataLayer.push(%s);\n</script>",
                json_encode(
                    $event,
                    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
                ),
            ))
            ->implode("\n");
    }
}
