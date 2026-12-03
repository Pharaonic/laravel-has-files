<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Support;

/**
 * Decides whether a change dispatches its Has Files events: the `events`
 * option, and the scopes opened by HasFiles::withoutFileEvents().
 *
 * The decision is taken when the change is made, so a change made inside a
 * scope stays silent when its transaction commits after the scope ended.
 *
 * @internal
 */
final class EventSwitch
{
    private static int $suppressed = 0;

    /**
     * Run the callback with Has Files events suppressed. Scopes nest, and the
     * previous state comes back even when the callback throws.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function suppress(callable $callback): mixed
    {
        self::$suppressed++;

        try {
            return $callback();
        } finally {
            self::$suppressed--;
        }
    }

    public static function enabled(): bool
    {
        return self::$suppressed === 0 && Config::events();
    }
}
