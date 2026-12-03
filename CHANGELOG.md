# Changelog

All notable changes to `concept7/statamic-data-layer-connector` are documented in this file.

## v1.1.0 - unreleased

### What's new

- The `{{ datalayer }}` script carries a CSP nonce, so it runs under a Content-Security-Policy without `'unsafe-inline'`. The nonce comes from the `nonce` parameter, Laravel's `Vite::cspNonce()` or the `csp-nonce` binding of `spatie/laravel-csp`.

### What's fixed

- Events are pushed after the window `load` event, so GA4 and Ads receive them with the visitor's stored consent instead of every consent type denied.

## v1.0.1 - 2026-12-02

### What's improved

- The addon is licensed commercially for the Statamic Marketplace.

## v1.0.0 - 2026-12-02

### What's new

- Data Layer form connector: configure Google Tag Manager `dataLayer` events per form in the Control Panel (Forms → Connect).
- Payload rows with form-field and system mentions (*Submission ID*, *Form handle*), `Text` or `Number` types, optional SHA-256 hashing and dot-notation keys for nested objects.
- Conditions per event, and a toggle to disable an event.
- `{{ datalayer }}` tag that pushes the flashed events on the first page view after the submit and keeps that page out of the static cache.
- Support for multi-page forms, with or without Forms Pro.
