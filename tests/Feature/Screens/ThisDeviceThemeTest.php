<?php

use App\Devnull\Account;
use App\Devnull\Theme;
use Illuminate\Support\Facades\Cache;
use Native\Mobile\Testing\Native;

beforeEach(function () {
    config(['devnull.url' => 'http://devnull.test']);
    serveApi(['GET /api/v1/me' => [currentUserJson()]]);
});

it('shows Theme after Color with System picked until you choose', function () {
    signIn();

    $screen = Native::visit('/profile/device')
        ->assertSee('Theme')
        ->assertSee('System follows your operating system, choosing another option locks the app to that theme.')
        ->assertNativeNotCalled('System.SetAppearance');

    $sections = findNodes($screen->tree(), fn (array $node): bool => in_array($node['ref'] ?? null, ['color', 'theme', 'timezone'], true));

    expect(array_column($sections, 'ref'))->toBe(['color', 'theme', 'timezone'])
        ->and(nodeByRef($screen, 'theme-choice')['props']['options'] ?? null)->toBe(['System', 'Light', 'Dark'])
        ->and(nodeByRef($screen, 'theme-choice')['props']['value'] ?? null)->toBe(0);
});

it('pins the app to the theme you choose', function (int $index, string $mode) {
    signIn();

    Native::visit('/profile/device')
        ->changeTab('theme-choice', $index)
        ->assertNativeCalled('System.SetAppearance', fn (array $params): bool => $params['mode'] === $mode);

    expect(app(Account::class)->theme()->value)->toBe($mode)
        ->and(nodeByRef(Native::visit('/profile/device'), 'theme-choice')['props']['value'] ?? null)->toBe($index);
})->with([
    'light' => [1, 'light'],
    'dark' => [2, 'dark'],
]);

it('hands the app back to the phone with System', function () {
    signIn();
    app(Account::class)->rememberTheme(Theme::Dark);

    $screen = Native::visit('/profile/device');

    expect(nodeByRef($screen, 'theme-choice')['props']['value'] ?? null)->toBe(2);

    $screen->changeTab('theme-choice', 0)
        ->assertNativeCalled('System.SetAppearance', fn (array $params): bool => $params['mode'] === 'system');

    expect(app(Account::class)->theme())->toBe(Theme::System);
});

it('ignores a choice that is not one of the three', function () {
    signIn();

    Native::visit('/profile/device')
        ->changeTab('theme-choice', 5)
        ->assertNativeNotCalled('System.SetAppearance');

    expect(app(Account::class)->theme())->toBe(Theme::System);
});

it('remembers the theme you chose, and is on System until you choose', function () {
    $account = app(Account::class);

    expect($account->theme())->toBe(Theme::System);

    $account->rememberTheme(Theme::Dark);

    expect($account->theme())->toBe(Theme::Dark);

    Cache::forever('devnull.theme', 'sepia');

    expect($account->theme())->toBe(Theme::System);
});

it('keeps your theme when you sign out, as the phone keeps the app in it', function () {
    $account = app(Account::class);
    $account->rememberTheme(Theme::Light);

    $account->forget();

    expect($account->theme())->toBe(Theme::Light);
});
