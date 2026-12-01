<?php

use Devnull\AdaptiveLayout\Elements\AdaptiveBar;
use Devnull\AdaptiveLayout\Elements\AdaptiveCollapsed;
use Devnull\AdaptiveLayout\Elements\AdaptiveFeed;
use Native\Mobile\Edge\CallbackRegistry;
use Native\Mobile\Edge\Element;

/**
 * The props an element sends to the native side, as the screen's tree carries them.
 *
 * @return array<string, mixed>
 */
function adaptiveProps(Element $element): array
{
    return $element->toArray(new CallbackRegistry)['props'] ?? [];
}

it('defaults to the landscape rule and an even split', function () {
    $props = adaptiveProps(AdaptiveFeed::make());

    expect($props['split_rule'])->toBe('landscape')
        ->and($props['primary_width'])->toBe(0.0);
});

it('takes the pad-or-landscape rule and a sidebar width', function () {
    $feed = AdaptiveFeed::make();
    $feed->applyAttributes(['split-rule' => 'pad-or-landscape', 'primary-width' => '320']);

    $props = adaptiveProps($feed);

    expect($props['split_rule'])->toBe('pad-or-landscape')
        ->and($props['primary_width'])->toBe(320.0);
});

it('refuses an unknown split rule', function () {
    AdaptiveFeed::make()->applyAttributes(['split-rule' => 'portrait']);
})->throws(InvalidArgumentException::class);

it('marks a bar with back', function () {
    $bar = AdaptiveBar::make();
    $bar->applyAttributes(['title' => 'Account', 'back' => true]);

    expect(adaptiveProps($bar)['back'])->toBeTrue()
        ->and(adaptiveProps(AdaptiveBar::make()->title('Account'))['back'] ?? false)->toBeFalse();
});

it('renders a collapsed child', function () {
    expect(AdaptiveCollapsed::make()->toArray(new CallbackRegistry)['type'])->toBe('adaptive_collapsed');
});
