<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Actions;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Pharaonic\Laravel\Files\Definitions\AbstractFile;
use Pharaonic\Laravel\Files\Models\File;
use Pharaonic\Laravel\Files\Support\Attachments;
use Pharaonic\Laravel\Uploader\Models\Upload;

/**
 * Add files to a multiple fileable, at the end or from a position.
 *
 * @internal
 */
final class AddFiles
{
    public function __construct(private Attachments $attachments)
    {
    }

    /**
     * @param  list<UploadedFile|Upload>  $inputs
     * @return Collection<int, File>
     */
    public function handle(AbstractFile $definition, array $inputs, ?int $position = null): Collection
    {
        $existing = $this->attachments->fresh($definition->name());

        if ($position !== null && ($position < 1 || $position > $existing->count() + 1)) {
            throw new InvalidArgumentException('The position must be between 1 and '.($existing->count() + 1).'.');
        }

        $types = $definition->check($inputs, $existing, $this->attachments->owner());

        return (new AttachFiles($this->attachments))->handle($definition, $inputs, $types, $existing, $position);
    }
}
