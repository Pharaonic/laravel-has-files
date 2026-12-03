<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Support;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use WeakMap;

/**
 * Keeps the values assigned to fileables until the model is saved. State is
 * held per model instance, outside its properties, so it is never serialized,
 * cloned or replicated.
 *
 * @internal
 */
final class StagedFiles
{
    /**
     * @var WeakMap<Model, array<string, mixed>>|null
     */
    private static ?WeakMap $pending = null;

    /**
     * Keep an assigned value until the model is saved.
     *
     * @throws InvalidArgumentException when the value does not fit the fileable.
     */
    public static function stage(Model $owner, string $name, mixed $value): void
    {
        Inputs::of(Declarations::get($owner, $name), $value);

        $pending = self::pending();
        $changes = $pending[$owner] ?? [];
        $changes[$name] = $value;
        $pending[$owner] = $changes;
    }

    /**
     * The assigned values not saved yet, by name.
     *
     * @return array<string, mixed>
     */
    public static function of(Model $owner): array
    {
        return self::pending()[$owner] ?? [];
    }

    /**
     * Forget assigned values once they are saved; a value assigned again since is kept.
     *
     * @param  array<string, mixed>  $saved
     */
    public static function forget(Model $owner, array $saved): void
    {
        $pending = self::pending();
        $changes = $pending[$owner] ?? [];

        foreach ($saved as $name => $value) {
            if (array_key_exists($name, $changes) && $changes[$name] === $value) {
                unset($changes[$name]);
            }
        }

        if ($changes === []) {
            unset($pending[$owner]);
        } else {
            $pending[$owner] = $changes;
        }
    }

    /**
     * @return WeakMap<Model, array<string, mixed>>
     */
    private static function pending(): WeakMap
    {
        if (self::$pending === null) {
            /** @var WeakMap<Model, array<string, mixed>> $map */
            $map = new WeakMap;
            self::$pending = $map;
        }

        return self::$pending;
    }
}
