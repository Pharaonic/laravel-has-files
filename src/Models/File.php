<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use LogicException;
use Pharaonic\Laravel\Files\Contracts\HasFilesContract;
use Pharaonic\Laravel\Files\Support\Attachments;
use Pharaonic\Laravel\Files\Support\Config;
use Pharaonic\Laravel\Files\Support\MimeTypes;
use Pharaonic\Laravel\Uploader\Models\Upload;
use stdClass;

/**
 * One file attached to an owner model under a fileable name.
 *
 * @property int $id
 * @property string $fileable_type
 * @property int|string $fileable_id
 * @property int $upload_id
 * @property string $name
 * @property int $position
 * @property bool $is_active
 * @property bool $owns_upload
 * @property stdClass|null $meta
 * @property-read string|null $url
 * @property-read string|null $thumbnail
 * @property-read string|null $mime
 * @property-read int|null $size
 * @property-read string|null $extension
 * @property-read string|null $type
 * @property-read Upload|null $upload
 * @property-read Model|null $fileable
 * @property-read \Illuminate\Support\Carbon|null $created_at
 * @property-read \Illuminate\Support\Carbon|null $updated_at
 */
class File extends Model
{
    /**
     * Rows are written by the fileable handlers, which fill them explicitly.
     *
     * @var array<int, string>
     */
    protected $guarded = ['*'];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'upload_id' => 'integer',
        'position' => 'integer',
        'is_active' => 'boolean',
        'owns_upload' => 'boolean',
        'meta' => 'object',
    ];

    /**
     * The upload carries storage details (disk, path) that stay out of JSON.
     *
     * @var array<int, string>
     */
    protected $hidden = ['upload', 'fileable', 'owns_upload'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'position' => 1,
        'is_active' => true,
        'owns_upload' => false,
    ];

    public function getTable()
    {
        return Config::table();
    }

    public function getConnectionName()
    {
        return Config::connection() ?? parent::getConnectionName();
    }

    /**
     * The upload, read on its own connection even when the files table is on another one.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<Upload, $this>
     */
    public function upload()
    {
        $upload = new Upload;
        $upload->setConnection($upload->getConnection()->getName());

        return $this->newBelongsTo($upload->newQuery(), $this, 'upload_id', $upload->getKeyName(), 'upload');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\MorphTo<\Illuminate\Database\Eloquent\Model, $this>
     */
    public function fileable()
    {
        return $this->morphTo();
    }

    public function getUrlAttribute(): ?string
    {
        return $this->upload?->url;
    }

    public function getThumbnailAttribute(): ?string
    {
        return $this->upload?->thumbnail?->url;
    }

    public function getMimeAttribute(): ?string
    {
        return $this->upload?->mime;
    }

    public function getSizeAttribute(): ?int
    {
        return $this->upload?->size;
    }

    public function getExtensionAttribute(): ?string
    {
        return $this->upload?->extension;
    }

    /**
     * The file type: image, video, audio, document, archive, or null for any other.
     */
    public function getTypeAttribute(): ?string
    {
        $mime = $this->upload?->mime;

        return $mime === null ? null : MimeTypes::typeOf($mime);
    }

    /**
     * A temporary URL of the file, on disks that support them.
     */
    public function temporaryUrl(?int $minutes = null): ?string
    {
        return $this->upload?->temporaryUrl($minutes);
    }

    /**
     * Store the metadata as a JSON object: an empty array becomes `{}`.
     *
     * @param  mixed  $value
     *
     * @throws InvalidArgumentException when the value is not an object-like array.
     */
    public function setMetaAttribute($value): void
    {
        if ($value === null) {
            $this->attributes['meta'] = null;

            return;
        }

        if ($value instanceof stdClass) {
            $value = (array) $value;
        }

        if (! is_array($value) || ($value !== [] && array_keys($value) === range(0, count($value) - 1))) {
            throw new InvalidArgumentException('File metadata must be an array with string keys, or null.');
        }

        $this->attributes['meta'] = $value === [] ? '{}' : json_encode($value, JSON_THROW_ON_ERROR);
    }

    public function isActive(): bool
    {
        return $this->is_active;
    }

    /**
     * Activate the file. Activation changes no file and no position.
     */
    public function enable(): static
    {
        $this->attachments()->activate($this->name, $this->asCollection(), true);

        return $this;
    }

    /**
     * Deactivate the file. It keeps its position and its upload.
     */
    public function disable(): static
    {
        $this->attachments()->activate($this->name, $this->asCollection(), false);

        return $this;
    }

    public function toggle(): static
    {
        $this->attachments()->activate($this->name, $this->asCollection(), ! $this->is_active);

        return $this;
    }

    /**
     * @return Collection<int, File>
     */
    private function asCollection(): Collection
    {
        /** @var Collection<int, File> $files */
        $files = new Collection([$this]);

        return $files;
    }

    /**
     * Replace the metadata; null removes it.
     *
     * @param  array<string, mixed>|null  $meta
     */
    public function setMeta(?array $meta): static
    {
        $this->attachments()->setMeta($this, $meta);

        return $this;
    }

    /**
     * Detach the file from its owner. The following files move up one position.
     */
    public function remove(): void
    {
        $this->attachments()->remove($this);
    }

    /**
     * Move the file to a position, from 1 to the number of files.
     */
    public function moveTo(int $position): static
    {
        $this->attachments()->move($this, $position);

        return $this;
    }

    public function moveUp(): static
    {
        return $this->moveTo(max(1, $this->position - 1));
    }

    public function moveDown(): static
    {
        return $this->moveTo(min($this->position + 1, $this->attachments()->count($this->name)));
    }

    public function moveToFirst(): static
    {
        return $this->moveTo(1);
    }

    public function moveToLast(): static
    {
        return $this->moveTo($this->attachments()->count($this->name));
    }

    private function attachments(): Attachments
    {
        $owner = $this->fileable;

        if (! $this->exists || ! $owner instanceof Model || ! $owner instanceof HasFilesContract) {
            throw new LogicException('The file is not attached to a model using HasFiles.');
        }

        return new Attachments($owner);
    }
}
