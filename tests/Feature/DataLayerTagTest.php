<?php

use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;

beforeEach(function (): void {
    View::addLocation(__DIR__.'/../__fixtures__/views');
});

function renderTag(): string
{
    return view('thanks')->render();
}

it('renders nothing without flashed events', function (): void {
    expect(trim(renderTag()))->toBe('');
});

it('renders one push per flashed event', function (): void {
    session()->flash('datalayer.events.first', ['event' => 'lead']);
    session()->flash('datalayer.events.second', ['event' => 'brochure']);

    $output = renderTag();

    expect(substr_count($output, 'window.dataLayer.push('))->toBe(2)
        ->and(strpos($output, '"lead"'))->toBeLessThan(strpos($output, '"brochure"'));
});

it('pushes on window load, after a consent tool has sent its consent update', function (): void {
    session()->flash('datalayer.events.first', ['event' => 'lead']);

    expect(renderTag())->toContain("window.addEventListener('load', () => window.dataLayer.push(");
});

it('escapes script-breaking characters', function (): void {
    session()->flash('datalayer.events.first', [
        'event' => 'lead',
        'name' => '</script><script>alert(1)',
    ]);

    $output = renderTag();

    expect($output)->not->toContain('</script><script>alert(1)')
        ->and($output)->toContain(trim(json_encode('</script>', JSON_HEX_TAG), '"'));
});

it('renders nothing on the second request', function (): void {
    session()->flash('datalayer.events.first', ['event' => 'lead']);
    session()->ageFlashData();

    expect(renderTag())->toContain('window.dataLayer.push(');

    session()->ageFlashData();

    expect(renderTag())->not->toContain('window.dataLayer.push(');
});

it('marks the page uncacheable when it pushes events', function (): void {
    session()->flash('datalayer.events.first', ['event' => 'lead']);

    renderTag();

    expect(request()->attributes->get('statamic.static_caching.uncacheable'))->toBeTrue();
});

it('leaves the page cacheable without events', function (): void {
    renderTag();

    expect(request()->attributes->get('statamic.static_caching.uncacheable'))->toBeNull();
});

it('skips an event that cannot be encoded instead of breaking the page', function (): void {
    session()->flash('datalayer.events.broken', [
        'event' => 'lead',
        'gclid' => "\xB1\x31",
    ]);
    session()->flash('datalayer.events.fine', ['event' => 'brochure']);

    $output = renderTag();

    expect(substr_count($output, 'window.dataLayer.push('))->toBe(1)
        ->and($output)->toContain('"brochure"');
});

it('renders the script without a nonce when there is none', function (): void {
    session()->flash('datalayer.events.first', ['event' => 'lead']);

    expect(renderTag())->toContain("<script>\n");
});

it('adds the Vite csp nonce to the script', function (): void {
    Vite::useCspNonce('from-vite');
    session()->flash('datalayer.events.first', ['event' => 'lead']);

    expect(renderTag())->toContain('<script nonce="from-vite">');
});

it('prefers the nonce parameter over the Vite csp nonce', function (): void {
    Vite::useCspNonce('from-vite');
    session()->flash('datalayer.events.first', ['event' => 'lead']);

    expect(view('thanks-with-nonce')->render())->toContain('<script nonce="from-param">');
});

it('falls back to the csp-nonce binding', function (): void {
    app()->instance('csp-nonce', 'from-binding');
    session()->flash('datalayer.events.first', ['event' => 'lead']);

    expect(renderTag())->toContain('<script nonce="from-binding">');
});
