<?php

namespace App\Devnull;

use App\Icons\Lucide;

/**
 * The rows of the Account screen's sidebar on a wide window, each opening its sections beside it. A row can gather
 * several of the long scroll's sections, such as Features for the switches that turn a feature on or off. Terms and
 * privacy, Delete account and Sign out sit apart at the bottom. Sign out opens nothing: it asks you to confirm. Safety
 * opens the muted and blocked lists themselves, rather than a section with a button to them.
 */
enum AccountSection: string
{
    case Profile = 'profile';
    case Timezone = 'timezone';
    case Features = 'features';
    case Notifications = 'notifications';
    case Safety = 'safety';
    case Devices = 'devices';
    case Terms = 'terms';
    case Delete = 'delete';
    case SignOut = 'sign-out';

    public function title(): string
    {
        return match ($this) {
            self::Profile => 'Profile',
            self::Timezone => 'Timezone',
            self::Features => 'Features',
            self::Notifications => 'Notifications',
            self::Safety => 'Safety',
            self::Devices => 'Devices',
            self::Terms => 'Terms and privacy',
            self::Delete => 'Delete account',
            self::SignOut => 'Sign out',
        };
    }

    public function icon(): Lucide
    {
        return match ($this) {
            self::Profile => Lucide::UserRound,
            self::Timezone => Lucide::Clock3,
            self::Features => Lucide::Sparkles,
            self::Notifications => Lucide::Bell,
            self::Safety => Lucide::Shield,
            self::Devices => Lucide::TabletSmartphone,
            self::Terms => Lucide::Bookmark,
            self::Delete => Lucide::Trash2,
            self::SignOut => Lucide::LogOut,
        };
    }

    /**
     * The long scroll's sections this row opens, in order, by their partial's name. Apple ID only shows where Apple
     * is offered. Safety and Sign out open no sections.
     *
     * @return list<string>
     */
    public function sections(bool $offersApple): array
    {
        return match ($this) {
            self::Profile => ['profile', 'color'],
            self::Timezone => ['timezone'],
            self::Features => ['pasteis', 'remotes', 'who-to-follow'],
            self::Notifications => ['push'],
            self::Devices => $offersApple ? ['apple', 'this-phone'] : ['this-phone'],
            self::Terms => ['terms'],
            self::Delete => ['delete'],
            self::Safety, self::SignOut => [],
        };
    }

    public function setApart(): bool
    {
        return in_array($this, [self::Terms, self::Delete, self::SignOut], true);
    }

    public function hasPane(): bool
    {
        return $this !== self::SignOut;
    }

    /**
     * The rows that are about your profile, which the screen only shows once it has loaded.
     */
    public function needsProfile(): bool
    {
        return in_array($this, [self::Profile, self::Timezone, self::Features], true);
    }

    /**
     * The rows the screen can show now, in order.
     *
     * @return list<self>
     */
    public static function available(bool $hasProfile): array
    {
        return array_values(array_filter(self::cases(), fn (self $section): bool => $hasProfile || ! $section->needsProfile()));
    }
}
