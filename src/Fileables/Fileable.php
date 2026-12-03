<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Fileables;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use LogicException;
use Pharaonic\Laravel\Files\Definitions\AbstractFile;
use Pharaonic\Laravel\Files\Models\File;
use Pharaonic\Laravel\Files\Support\Attachments;

/**
 * The files of one fileable of one model. Reading never writes; writes need a saved model.
 */
abstract class Fileable
{
    /**
     * @internal Read fileables through the model: $model->file('cover').
     */
    public function __construct(
        protected Model $owner,
        protected AbstractFile $definition,
    ) {
    }

    /**
     * The fileable name.
     */
    public function name(): string
    {
        return $this->definition->name();
    }

    /**
     * Whether the fileable has at least one file, active or not.
     */
    abstract public function exists(): bool;

    /**
     * The one file a write attached.
     *
     * @param  Collection<int, File>  $files
     */
    protected static function one(Collection $files): File
    {
        $file = $files->first();

        if (! $file instanceof File) {
            throw new LogicException('No file was attached.');
        }

        return $file;
    }

    protected function attachments(): Attachments
    {
        return new Attachments($this->owner);
    }
}
