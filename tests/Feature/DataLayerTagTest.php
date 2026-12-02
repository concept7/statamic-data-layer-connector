<?php

use Illuminate\Support\Facades\View;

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
