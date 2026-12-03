<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Support;

use Illuminate\Container\Container;
use RuntimeException;

/**
 * @internal
 */
final class Resolve
{
    /**
     * @template T of object
     *
     * @param  class-string<T>  $class
     * @return T
     */
    public static function make(string $class): object
    {
        $instance = Container::getInstance()->make($class);

        if (! $instance instanceof $class) {
            throw new RuntimeException('The container did not resolve ['.$class.'].');
        }

        return $instance;
    }

    public static function transactions(): Transactions
    {
        return self::make(Transactions::class);
    }
}
