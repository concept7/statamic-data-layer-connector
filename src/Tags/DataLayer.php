<?php

namespace Concept7\StatamicDataLayerConnector\Tags;

use Illuminate\Support\Facades\Vite;
use JsonException;
use Statamic\Tags\Tags;

class DataLayer extends Tags
{
    protected static $handle = 'datalayer';

    /**
     * The {{ datalayer }} tag.
     *
     * Renders one dataLayer push per event the DataLayer connector flashed on the submit, so
     * only the first page view after the submit's redirect gets them. Place it inside
     * {{ nocache }}, after the Google Tag Manager or consent snippet. A page that pushes events is
     * never stored in the static cache, so one visitor's data cannot reach the next. An event that
     * cannot be encoded is skipped rather than breaking the page.
     *
     * The push waits for window load: a consent tool sends its Consent Mode update once it has
     * read the stored preferences, which happens after the inline scripts in the body have run.
     * An event pushed before that update reaches GA4 and Ads with every consent type denied.
     *
     * Under a Content-Security-Policy without 'unsafe-inline', the script carries a nonce: the
     * `nonce` parameter when given, otherwise Laravel's Vite::cspNonce(), which any CSP package
     * can fill with Vite::useCspNonce(), otherwise the `csp-nonce` binding of spatie/laravel-csp.
     */
    public function index(): string
    {
        $events = session('datalayer.events', []);

        if (filled($events)) {
            request()->attributes->set('statamic.static_caching.uncacheable', true);
        }

        $nonce = $this->params->get('nonce')
            ?? Vite::cspNonce()
            ?? (app()->bound('csp-nonce') ? app('csp-nonce') : null);
        $nonceAttribute = filled($nonce) ? ' nonce="'.e($nonce).'"' : '';

        return collect($events)
            ->map(function (array $event) use ($nonceAttribute): ?string {
                try {
                    $json = json_encode(
                        $event,
                        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
                    );
                } catch (JsonException) {
                    return null;
                }

                return "<script{$nonceAttribute}>\n    window.dataLayer = window.dataLayer || [];\n    window.addEventListener('load', () => window.dataLayer.push({$json}));\n</script>";
            })
            ->filter()
            ->implode("\n");
    }
}
