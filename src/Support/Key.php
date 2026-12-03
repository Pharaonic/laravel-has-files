<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Support;

/**
 * Model keys and query values as scalars.
 *
 * @internal
 */
final class Key
{
    public static function string(mixed $value): string
    {
        return is_int($value) || is_string($value) || is_float($value) ? (string) $value : '';
    }

    public static function int(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    /**
     * @param  iterable<mixed>  $values
     * @return list<int>
     */
    public static function ints(iterable $values): array
    {
        $ints = [];

        foreach ($values as $value) {
            $ints[] = self::int($value);
        }

        return $ints;
    }
}
