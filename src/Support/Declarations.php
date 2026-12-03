<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Support;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Pharaonic\Laravel\Files\Contracts\HasFilesContract;
use Pharaonic\Laravel\Files\Definitions\AbstractFile;
use stdClass;

/**
 * Resolves the fileables of owner models.
 *
 * @internal
 */
final class Declarations
{
    /**
     * The validated definitions, by name. They are resolved again on every call,
     * so definitions may depend on the model or the config.
     *
     * @return array<string, AbstractFile>
     *
     * @throws InvalidArgumentException when a definition is invalid or conflicts with the model.
     */
    public static function all(Model $owner): array
    {
        if (! $owner instanceof HasFilesContract) {
            throw new InvalidArgumentException('The ['.get_class($owner).'] model must implement '.HasFilesContract::class.'.');
        }

        $declared = $owner->fileables();

        $definitions = [];

        foreach ($declared as $definition) {
            $name = $definition->name();

            if (isset($definitions[$name])) {
                throw new InvalidArgumentException('The ['.$name.'] fileable is declared twice on ['.get_class($owner).'].');
            }

            self::assertNoConflict($owner, $name);
            $definition->assertValid();

            $definitions[$name] = $definition;
        }

        return $definitions;
    }

    /**
     * @throws InvalidArgumentException when the model declares no such fileable.
     */
    public static function get(Model $owner, string $name): AbstractFile
    {
        $definition = self::find($owner, $name);

        if ($definition === null) {
            throw new InvalidArgumentException('The ['.get_class($owner).'] model has no ['.$name.'] fileable.');
        }

        return $definition;
    }

    public static function find(Model $owner, string $name): ?AbstractFile
    {
        return self::all($owner)[$name] ?? null;
    }

    /**
     * @throws InvalidArgumentException
     */
    private static function assertNoConflict(Model $owner, string $name): void
    {
        $reserved = array_filter([
            $owner->getKeyName(),
            $owner->usesTimestamps() ? $owner->getCreatedAtColumn() : null,
            $owner->usesTimestamps() ? $owner->getUpdatedAtColumn() : null,
            method_exists($owner, 'getDeletedAtColumn') ? $owner->getDeletedAtColumn() : null,
        ]);

        if (in_array($name, $reserved, true)
            || method_exists($owner, $name)
            || $owner->hasGetMutator($name)
            || $owner->hasSetMutator($name)
            || $owner->hasCast($name)
            || self::isColumn($owner, $name)
        ) {
            throw new InvalidArgumentException('The ['.$name.'] fileable conflicts with an attribute, cast, accessor, relation or method of ['.get_class($owner).'].');
        }
    }

    /**
     * Whether the model was read with a column of that name.
     */
    private static function isColumn(Model $owner, string $name): bool
    {
        $missing = new stdClass;

        return $owner->getRawOriginal($name, $missing) !== $missing;
    }
}
