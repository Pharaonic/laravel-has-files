<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Concerns;

use InvalidArgumentException;
use Pharaonic\Laravel\Files\Definitions\AbstractFile;
use Pharaonic\Laravel\Uploader\Processing\Audio as AudioOptions;
use Pharaonic\Laravel\Uploader\Processing\Image as ImageOptions;
use Pharaonic\Laravel\Uploader\Processing\Video as VideoOptions;

/**
 * Where new uploads are stored, and the processing passed to the Uploader.
 *
 * @internal Used by AbstractFile.
 */
trait HasStorageSettings
{
    protected ?string $disk = null;

    protected ?string $path = null;

    protected ?string $visibility = null;

    /**
     * The disk new uploads are stored on.
     */
    public function disk(string $disk): static
    {
        $this->assertField('disk');
        $this->disk = $disk;

        return $this;
    }

    /**
     * The directory new uploads are stored in, under the Uploader's base path.
     */
    public function path(string $path): static
    {
        $this->assertField('path');
        $this->path = $path;

        return $this;
    }

    /**
     * The visibility of new uploads on non-local disks: public or private.
     */
    public function visibility(string $visibility): static
    {
        $this->assertField('visibility');

        if (! in_array($visibility, ['public', 'private'], true)) {
            throw new InvalidArgumentException('The visibility must be public or private.');
        }

        $this->visibility = $visibility;

        return $this;
    }

    /**
     * The Uploader options of a new file: the storage settings of the fileable,
     * plus the processing of the file's type when processing was asked for.
     *
     * @internal
     *
     * @return array<string, mixed>
     */
    public function uploadOptions(AbstractFile $type): array
    {
        $options = array_filter(['disk' => $this->disk, 'path' => $this->path, 'visibility' => $this->visibility]);
        $processing = $type->processing();

        return $processing === null ? $options : $options + ['processing' => $processing];
    }

    /**
     * The Uploader processing options, only when processing was asked for.
     */
    protected function processing(): ImageOptions|VideoOptions|AudioOptions|null
    {
        return null;
    }
}
