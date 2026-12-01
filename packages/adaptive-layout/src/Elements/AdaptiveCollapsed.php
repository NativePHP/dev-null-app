<?php

namespace Devnull\AdaptiveLayout\Elements;

use Native\Mobile\Edge\CallbackRegistry;
use Native\Mobile\Edge\Element;

/**
 * What the feed host shows when it has one column, in place of the primary column and its stack of details. A
 * screen that reads differently on one column, like Account's long scroll, puts it here. Without one, the host
 * keeps the primary column and pushes details over it, as before.
 */
class AdaptiveCollapsed extends Element
{
    protected string $type = 'adaptive_collapsed';

    protected array $componentProps = [];

    public static function make(): static
    {
        return new static;
    }

    protected function resolveProps(CallbackRegistry $registry): array
    {
        return $this->componentProps;
    }
}
