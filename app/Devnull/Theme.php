<?php

namespace App\Devnull;

/**
 * The theme options for the app. Each value is a mode that System::setAppearance() accepts.
 * System follows the phone's theme and is the default.
 * The cases are in the order the Account screen shows them.
 */
enum Theme: string
{
    case System = 'system';
    case Light = 'light';
    case Dark = 'dark';

    public function label(): string
    {
        return match ($this) {
            self::System => 'System',
            self::Light => 'Light',
            self::Dark => 'Dark',
        };
    }
}
