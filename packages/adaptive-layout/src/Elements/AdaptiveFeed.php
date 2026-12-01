<?php

namespace Devnull\AdaptiveLayout\Elements;

use InvalidArgumentException;
use Native\Mobile\Edge\CallbackRegistry;
use Native\Mobile\Edge\Element;

class AdaptiveFeed extends Element
{
    protected string $type = 'adaptive_feed';

    /**
     * The rules a wide window can split by. Landscape splits a regular-width window that is wider than it is tall.
     * Pad-or-landscape also splits an iPad's in portrait, as iPad Settings does.
     */
    public const array SplitRules = ['landscape', 'pad-or-landscape'];

    protected array $componentProps = ['depth' => 0, 'intent_revision' => 0, 'split' => true, 'split_rule' => 'landscape', 'primary_width' => 0.0];

    public static function make(): static
    {
        return new static;
    }

    public function depth(int $depth): static
    {
        $this->componentProps['depth'] = max(0, $depth);

        return $this;
    }

    /**
     * Whether a wide window shows the detail column beside the primary one. Off, it keeps one column.
     */
    public function split(bool $split = true): static
    {
        $this->componentProps['split'] = $split;

        return $this;
    }

    /**
     * Which windows get two columns: one of SplitRules.
     */
    public function splitRule(string $rule): static
    {
        if (! in_array($rule, self::SplitRules, true)) {
            throw new InvalidArgumentException("Unknown split rule [{$rule}]. Use one of: ".implode(', ', self::SplitRules).'.');
        }

        $this->componentProps['split_rule'] = $rule;

        return $this;
    }

    /**
     * How wide the primary column is when the window splits, in points, like a sidebar. Zero splits it evenly. A
     * display with a fold always splits at the fold, whatever this says.
     */
    public function primaryWidth(float $points): static
    {
        $this->componentProps['primary_width'] = max(0.0, $points);

        return $this;
    }

    public function onChange(string $method): static
    {
        $this->componentProps['on_change'] = $method;

        return $this;
    }

    public function applyAttributes(array $attrs): void
    {
        if (isset($attrs['depth'])) {
            $this->depth((int) $attrs['depth']);
        }

        if (isset($attrs['intent-revision'])) {
            $this->componentProps['intent_revision'] = (int) $attrs['intent-revision'];
        }

        if (array_key_exists('split', $attrs)) {
            $this->split((bool) $attrs['split']);
        }

        if (isset($attrs['split-rule'])) {
            $this->splitRule((string) $attrs['split-rule']);
        }

        if (isset($attrs['primary-width'])) {
            $this->primaryWidth((float) $attrs['primary-width']);
        }

        if (isset($attrs['_change'])) {
            $this->onChange($attrs['_change']);
        }
    }

    protected function resolveProps(CallbackRegistry $registry): array
    {
        $props = $this->componentProps;

        if (isset($props['on_change'])) {
            $props['on_change'] = $registry->register($props['on_change']);
        }

        return $props;
    }
}
