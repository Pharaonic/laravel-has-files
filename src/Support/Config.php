<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Support;

use Illuminate\Support\Facades\Config as Repository;
use InvalidArgumentException;
use Pharaonic\Laravel\Files\Models\File;

/**
 * @internal
 */
final class Config
{
    public const KEY_TYPES = ['integer', 'uuid', 'ulid', 'string'];

    /**
     * The attachment model class.
     *
     * @return class-string<File>
     *
     * @throws InvalidArgumentException when the configured model does not extend File.
     */
    public static function model(): string
    {
        $model = Repository::get('pharaonic.files.model') ?? File::class;

        if (! is_string($model) || ! is_a($model, File::class, true)) {
            throw new InvalidArgumentException('The [pharaonic.files.model] option must be a class extending '.File::class.'.');
        }

        return $model;
    }

    public static function table(): string
    {
        $table = Repository::get('pharaonic.files.table');

        return is_string($table) && $table !== '' ? $table : 'files';
    }

    public static function connection(): ?string
    {
        $connection = Repository::get('pharaonic.files.connection');

        return is_string($connection) && $connection !== '' ? $connection : null;
    }

    /**
     * @throws InvalidArgumentException when the key type is unknown.
     */
    public static function keyType(): string
    {
        $type = Repository::get('pharaonic.files.key_type') ?? 'integer';

        if (! is_string($type) || ! in_array($type, self::KEY_TYPES, true)) {
            throw new InvalidArgumentException('The [pharaonic.files.key_type] option must be one of: '.implode(', ', self::KEY_TYPES).'.');
        }

        return $type;
    }

    /**
     * Whether a soft delete detaches the owner's files. The deprecated
     * `detach_on_soft_delete` key still turns it on.
     */
    public static function cleanupOnSoftDelete(): bool
    {
        return Repository::get('pharaonic.files.cleanup_on_soft_delete') === true
            || Repository::get('pharaonic.files.detach_on_soft_delete') === true;
    }

    /**
     * Whether a permanent delete detaches the owner's files. Only an explicit `false` turns it off.
     */
    public static function cleanupOnForceDelete(): bool
    {
        return Repository::get('pharaonic.files.cleanup_on_force_delete') !== false;
    }

    /**
     * Whether Has Files dispatches its events. Only an explicit `false` turns them off.
     */
    public static function events(): bool
    {
        return Repository::get('pharaonic.files.events') !== false;
    }

    public static function keepReplacedUploads(): bool
    {
        return Repository::get('pharaonic.files.keep_replaced_uploads') === true;
    }
}
