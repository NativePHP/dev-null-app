<?php

use App\Devnull\AccountSection;

it('lists every sidebar row in the agreed order', function () {
    expect(array_map(fn (AccountSection $section): string => $section->title(), AccountSection::cases()))->toBe([
        'Profile',
        'Timezone',
        'Features',
        'Notifications',
        'Safety',
        'Devices',
        'Terms and privacy',
        'Delete account',
        'Sign out',
    ]);
});

it('groups the long scroll sections under their rows', function () {
    expect(AccountSection::Profile->sections(offersApple: true))->toBe(['profile', 'color'])
        ->and(AccountSection::Features->sections(offersApple: true))->toBe(['pasteis', 'remotes', 'who-to-follow'])
        ->and(AccountSection::Devices->sections(offersApple: true))->toBe(['apple', 'this-phone'])
        ->and(AccountSection::Safety->sections(offersApple: true))->toBe([]);
});

it('leaves Apple ID out of Devices when Apple is not offered', function () {
    expect(AccountSection::Devices->sections(offersApple: false))->toBe(['this-phone']);
});

it('leaves out profile rows without a profile', function () {
    $available = AccountSection::available(hasProfile: false);

    expect($available[0])->toBe(AccountSection::Notifications)
        ->and(array_filter($available, fn (AccountSection $section): bool => $section->needsProfile()))->toBeEmpty()
        ->and(AccountSection::available(hasProfile: true))->toBe(AccountSection::cases());
});

it('sets apart terms, delete and sign out', function () {
    $setApart = array_values(array_filter(AccountSection::cases(), fn (AccountSection $section): bool => $section->setApart()));

    expect($setApart)->toBe([AccountSection::Terms, AccountSection::Delete, AccountSection::SignOut]);
});

it('gives sign out no pane', function () {
    $withoutPane = array_values(array_filter(AccountSection::cases(), fn (AccountSection $section): bool => ! $section->hasPane()));

    expect($withoutPane)->toBe([AccountSection::SignOut]);
});
