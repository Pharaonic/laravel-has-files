<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Fileables;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Pharaonic\Laravel\Files\Models\File;
use Pharaonic\Laravel\Files\Support\Config;
use Pharaonic\Laravel\Uploader\Models\Upload;

/**
 * The file of a single fileable. Its properties read the file, and are null when there is none.
 *
 * @property-read int|null $id
 * @property-read string|null $url The file URL, or the fallback when there is no file.
 * @property-read string|null $thumbnail
 * @property-read \stdClass|null $meta
 * @property-read int|null $size
 * @property-read string|null $mime
 * @property-read string|null $extension
 * @property-read string|null $type
 * @property-read bool|null $is_active
 */
final class SingleFile extends Fileable
{
    /**
     * The properties read from the file.
     */
    private const PROPERTIES = ['id', 'url', 'thumbnail', 'meta', 'size', 'mime', 'extension', 'type', 'is_active'];

    /**
     * Attach a file, replacing the current one.
     */
    public function set(UploadedFile|Upload $input): File
    {
        return self::one($this->attachments()->set($this->definition, [$input]));
    }

    public function get(): ?File
    {
        $file = $this->attachments()->rows($this->name())->first();

        return $file instanceof File ? $file : null;
    }

    public function exists(): bool
    {
        return $this->get() !== null;
    }

    /**
     * Whether there is a file and it is active.
     */
    public function isActive(): bool
    {
        return $this->get()?->is_active === true;
    }

    /**
     * Activate the file; nothing happens when there is none.
     */
    public function enable(): self
    {
        $this->get()?->enable();

        return $this;
    }

    /**
     * Deactivate the file; nothing happens when there is none.
     */
    public function disable(): self
    {
        $this->get()?->disable();

        return $this;
    }

    /**
     * Switch the file's activation; nothing happens when there is none.
     */
    public function toggle(): self
    {
        $this->get()?->toggle();

        return $this;
    }

    /**
     * Replace the file's metadata.
     *
     * @param  array<string, mixed>|null  $meta
     *
     * @throws ModelNotFoundException when there is no file.
     */
    public function setMeta(?array $meta): self
    {
        $file = $this->get();

        if ($file === null) {
            throw (new ModelNotFoundException)->setModel(Config::model());
        }

        $file->setMeta($meta);

        return $this;
    }

    /**
     * Detach the file; nothing happens when there is none.
     */
    public function remove(): self
    {
        $this->attachments()->clear($this->definition);

        return $this;
    }

    /**
     * A temporary URL of the file, on disks that support them.
     */
    public function temporaryUrl(?int $minutes = null): ?string
    {
        return $this->get()?->temporaryUrl($minutes);
    }

    /**
     * @return mixed
     *
     * @throws InvalidArgumentException for a property files do not have.
     */
    public function __get(string $key)
    {
        if (! in_array($key, self::PROPERTIES, true)) {
            throw new InvalidArgumentException('The ['.$this->name().'] fileable has no ['.$key.'] property.');
        }

        $file = $this->get();

        if ($file === null) {
            return $key === 'url' ? $this->definition->fallbackUrl($this->owner) : null;
        }

        return $file->getAttribute($key);
    }

    public function __isset(string $key): bool
    {
        return in_array($key, self::PROPERTIES, true) && $this->__get($key) !== null;
    }
}
