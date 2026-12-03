<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Support;

use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Pharaonic\Laravel\Files\Definitions\AbstractFile;
use Pharaonic\Laravel\Uploader\Models\Upload;

/**
 * Turns a value given to a fileable into its list of files.
 *
 * @internal
 */
final class Inputs
{
    /**
     * One file for a single fileable, a list for a multiple one, and none for
     * null (or [] on a multiple one).
     *
     * @return list<UploadedFile|Upload>
     *
     * @throws InvalidArgumentException when the value does not fit the fileable.
     */
    public static function of(AbstractFile $definition, mixed $value): array
    {
        if ($value === null) {
            return [];
        }

        return $definition->isMultiple() ? self::many($definition->name(), $value) : self::one($definition->name(), $value);
    }

    /**
     * @return list<UploadedFile|Upload>
     */
    private static function one(string $name, mixed $value): array
    {
        if ($value instanceof UploadedFile || $value instanceof Upload) {
            return [$value];
        }

        throw new InvalidArgumentException('The ['.$name.'] fileable holds one file: give an UploadedFile, an Upload or null.');
    }

    /**
     * @return list<UploadedFile|Upload>
     */
    private static function many(string $name, mixed $value): array
    {
        if (! is_array($value) || ($value !== [] && array_keys($value) !== range(0, count($value) - 1))) {
            throw new InvalidArgumentException('The ['.$name.'] fileable holds several files: give a list of UploadedFile or Upload instances, an empty array or null.');
        }

        $inputs = [];

        foreach ($value as $input) {
            if (! $input instanceof UploadedFile && ! $input instanceof Upload) {
                throw new InvalidArgumentException('The ['.$name.'] fileable accepts UploadedFile and Upload instances only.');
            }

            $inputs[] = $input;
        }

        return $inputs;
    }
}
