<?php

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

    public static function detachOnSoftDelete(): bool
    {
        return Repository::get('pharaonic.files.detach_on_soft_delete') === true;
    }

    public static function keepReplacedUploads(): bool
    {
        return Repository::get('pharaonic.files.keep_replaced_uploads') === true;
    }
}
