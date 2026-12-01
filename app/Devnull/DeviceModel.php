<?php

namespace App\Devnull;

use Native\Mobile\Facades\Device;

/**
 * What kind of device the app runs on, as the device names its own model.
 */
final class DeviceModel
{
    /**
     * Whether the app runs on an iPad. iOS names every iPad's model "iPad", and Android never does. Each call asks
     * the device, so read it once when a screen opens.
     */
    public static function isIpad(): bool
    {
        $info = json_decode((string) Device::getInfo(), true);

        return is_array($info) && ($info['model'] ?? null) === 'iPad';
    }
}
