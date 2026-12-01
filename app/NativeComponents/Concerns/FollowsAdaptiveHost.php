<?php

namespace App\NativeComponents\Concerns;

/**
 * Reads what the two-column host reports through its change callback. A back report says which history the native
 * side saw, and one about an older history is dropped, so a late report never closes the wrong page.
 */
trait FollowsAdaptiveHost
{
    /**
     * The host's report, decoded, or null when it isn't one.
     *
     * @return array<string, mixed>|null
     */
    protected function hostReport(string $event): ?array
    {
        $change = json_decode($event, true);

        return is_array($change) && is_string($change['action'] ?? null) ? $change : null;
    }

    /**
     * How deep the history should be after a back report: the depth to keep, or null when the report is about a
     * history other than the one PHP has now.
     *
     * @param  array<string, mixed>  $change
     * @param  list<string>  $identities  The history PHP has now, oldest first.
     */
    protected function backDepthFrom(array $change, array $identities, int $revision): ?int
    {
        $expected = $change['expected_history'] ?? null;

        if (! is_array($expected)
            || ($change['expected_revision'] ?? null) !== $revision
            || ($change['expected_depth'] ?? null) !== count($expected)
            || array_slice($expected, 0, count($identities)) !== $identities) {
            return null;
        }

        $depth = $change['depth'] ?? count($identities) - 1;

        return is_int($depth) && $depth >= 0 && $depth < count($identities) ? $depth : null;
    }
}
