<?php

use App\Devnull\Account;
use App\NativeComponents\ThisDevice;
use Native\Mobile\Events\Alert\ButtonPressed;
use Native\Mobile\Testing\Native;
use Native\Mobile\Testing\TestableComponent;

beforeEach(function () {
    config(['devnull.url' => 'http://devnull.test']);
    serveApi(['GET /api/v1/me' => [currentUserJson()]]);
    signIn();
});

/**
 * Account on an iPhone or iPad, or on Android.
 */
function visitAccount(string $platform = 'ios'): TestableComponent
{
    return Native::visit('/profile/device', platform: $platform);
}

/**
 * Account, as the native host reports it laid out: wide in two columns, or not.
 */
function reportLayout(TestableComponent $screen, bool $wide): TestableComponent
{
    return $screen->call('hostChanged', json_encode(['action' => 'layout', 'wide' => $wide]));
}

/**
 * The right column's history, as the host's detail pages name it, oldest first.
 *
 * @return list<string>
 */
function accountPanes(TestableComponent $screen): array
{
    return array_map(
        fn (array $node): string => $node['props']['identity'],
        findNodes($screen->tree(), fn (array $node): bool => ($node['type'] ?? null) === 'adaptive_detail'),
    );
}

it('shows the long scroll until the host reports wide', function () {
    $screen = visitAccount();

    expect(accountPanes($screen))->toBe([])
        ->and(findNode($screen->tree(), fn (array $node): bool => ($node['type'] ?? null) === 'adaptive_collapsed'))->not->toBeNull();

    $screen->assertSee('Pastéis mode')->assertSee('Delete account');
});

it('selects the first section when it becomes wide', function () {
    $screen = reportLayout(visitAccount(), true);

    $screen->assertSet('selectedSection', 'profile');

    expect(accountPanes($screen))->toBe(['section-profile'])
        ->and(findNode($screen->tree(), fn (array $node): bool => ($node['type'] ?? null) === 'adaptive_collapsed'))->toBeNull();
});

it('swaps the pane when another section is chosen', function () {
    $screen = reportLayout(visitAccount(), true)->tap('section-timezone');

    $screen->assertSet('selectedSection', 'timezone');

    expect(accountPanes($screen))->toBe(['section-timezone']);
    nodeByRef($screen, 'choose-timezone');
});

it('draws a section without its title in a pane', function () {
    $screen = reportLayout(visitAccount(), true)->tap('section-delete');

    $screen->assertSee('Removes your /dev/null account');

    $titles = findNodes(nodeByRef($screen, 'delete-section'), fn (array $node): bool => ($node['type'] ?? null) === 'text' && ($node['props']['text'] ?? null) === 'Delete account');
    expect($titles)->toBe([]);
});

it('opens the muted and blocked lists straight in the Safety pane', function () {
    $screen = reportLayout(visitAccount(), true)->tap('section-safety');

    $screen->assertNoNavigation()->assertSee('Blocked');

    expect(accountPanes($screen))->toBe(['section-safety'])
        ->and(findNode($screen->tree(), fn (array $node): bool => ($node['ref'] ?? null) === 'muted-and-blocked'))->toBeNull();
});

it('still opens muted and blocked over the screen on one column', function () {
    visitAccount()
        ->tap('muted-and-blocked')
        ->assertNavigatedTo('/profile/safety');
});

it("shows each section's title in a grouped pane", function () {
    $screen = reportLayout(visitAccount(), true)->tap('section-features');

    $screen->assertSee('Pastéis mode')->assertSee('Remotes')->assertSee('Who to follow');

    expect(accountPanes($screen))->toBe(['section-features'])
        ->and(workspaceBar($screen, 'section-features')['props']['title'])->toBe('Features');
    nodeByRef($screen, 'pasteis-mode-switch');
    nodeByRef($screen, 'who-to-follow-switch');
});

it('leaves Apple ID out of Devices when Apple is not offered', function () {
    config(['devnull.apple_sign_in' => false]);

    $screen = reportLayout(visitAccount(), true)->tap('section-devices');

    nodeByRef($screen, 'fingerprint');

    expect(findNode($screen->tree(), fn (array $node): bool => ($node['ref'] ?? null) === 'apple'))->toBeNull();
});

it('asks to confirm sign out from the sidebar', function () {
    $screen = reportLayout(visitAccount(), true)->tap('section-sign-out');

    $screen->assertNativeCalled('Dialog.Alert', fn (array $params): bool => $params['title'] === 'Sign out?')
        ->assertSet('selectedSection', 'profile')
        ->emitNative(ButtonPressed::class, ['index' => 0, 'label' => 'Cancel', 'id' => 'sign-out'])
        ->assertNoNavigation();

    expect(app(Account::class)->user())->not->toBeNull();
});

it('goes back to Profile from the sidebar', function () {
    // With a platform set, back from the root screen is ignored, as the phone would; without one the harness keeps it.
    reportLayout(Native::test(ThisDevice::class), true)
        ->call('hostChanged', json_encode(['action' => 'dismiss']))
        ->assertWentBack();
});

it('falls back to the first section when the profile goes away', function () {
    $screen = reportLayout(visitAccount(), true)->tap('section-features');

    $screen->set('current', null)->assertSet('selectedSection', 'notifications');

    expect(accountPanes($screen))->toBe(['section-notifications']);
});

it('keeps an open sheet through a layout change', function () {
    $screen = visitAccount()->set('pickingTimezone', true);

    reportLayout($screen, true)->assertSet('pickingTimezone', true);

    expect(nodeByRef($screen, 'timezone-sheet')['props']['visible'])->toBeTrue();
});

it('hides the outer bar only when wide', function () {
    $screen = visitAccount();

    expect($screen->instance()->navigationOptions()?->hidden)->not->toBeTrue();

    reportLayout($screen, true);

    expect($screen->instance()->navigationOptions()?->hidden)->toBeTrue();
});

it('leaves Android as the long scroll', function () {
    $screen = reportLayout(visitAccount('android'), true);

    expect(findNode($screen->tree(), fn (array $node): bool => ($node['type'] ?? null) === 'adaptive_feed'))->toBeNull()
        ->and($screen->instance()->navigationOptions()?->hidden)->not->toBeTrue();
    $screen->assertSee('Pastéis mode');
});

it('brings the Safety pane up to date when you come back to Account', function () {
    holdRefreshes();
    keep('me/muted', safetyPageJson([safetyPersonJson('u2', 'ada', 'Ada Lovelace')]));
    keep('me/blocked', safetyPageJson([], path: 'me/blocked'));
    serveApi([
        'GET /api/v1/me' => [currentUserJson()],
        'GET /api/v1/me/muted' => [safetyPageJson([safetyPersonJson('u2', 'ada', 'Ada Lovelace')])],
        'GET /api/v1/me/blocked' => [safetyPageJson([], path: 'me/blocked')],
    ]);

    $screen = reportLayout(visitAccount(), true)->tap('section-safety')->assertSee('Ada Lovelace');

    // A profile opened from the pane unmutes Ada, which leaves the kept list without her.
    keep('me/muted', safetyPageJson([safetyPersonJson('u3', 'grace', 'Grace Hopper')]));

    $screen->call('onResume')->assertSee('Grace Hopper')->assertDontSee('Ada Lovelace');
});

it('opens in two columns on an iPad before the host reports', function () {
    Native::fakeBridge()->respondTo('Device.GetInfo', ['info' => json_encode(['model' => 'iPad', 'platform' => 'ios'])]);

    $screen = visitAccount();

    $screen->assertSet('wide', true)->assertSet('selectedSection', 'profile');

    expect(accountPanes($screen))->toBe(['section-profile'])
        ->and($screen->instance()->navigationOptions()?->hidden)->toBeTrue();
});

it('moves to Profile once your profile loads, unless you chose another section', function (?string $chosen, string $shown) {
    $screen = visitAccount();
    $profile = $screen->instance()->current;

    $screen = reportLayout($screen->set('current', null), true)->assertSet('selectedSection', 'notifications');

    if ($chosen !== null) {
        $screen->tap("section-{$chosen}");
    }

    $screen->set('current', $profile)->assertSet('selectedSection', $shown);
})->with([
    'nothing chosen' => [null, 'profile'],
    'Devices chosen' => ['devices', 'devices'],
]);

it('never puts a ref on screen twice when Account and its Safety pane both fail to refresh', function () {
    holdRefreshes();
    keep('me', currentUserJson());
    keep('me/muted', safetyPageJson([safetyPersonJson('u2', 'ada', 'Ada Lovelace')]));
    keep('me/blocked', safetyPageJson([], path: 'me/blocked'));
    fakeOffline();

    $screen = finishRefreshes(reportLayout(visitAccount(), true)->tap('section-safety'));
    $refs = array_map(fn (array $node): string => $node['ref'], findNodes($screen->tree(), fn (array $node): bool => isset($node['ref'])));

    expect(array_count_values($refs)['refresh-failed'] ?? 0)->toBeGreaterThan(0)
        ->and(array_filter(array_count_values($refs), fn (int $count): bool => $count > 1))->toBe([]);
});
