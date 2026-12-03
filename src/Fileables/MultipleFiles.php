<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Fileables;

use ArrayIterator;
use Countable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use IteratorAggregate;
use Pharaonic\Laravel\Files\Concerns\Filterable;
use Pharaonic\Laravel\Files\Models\File;
use Pharaonic\Laravel\Files\Support\Config;
use Pharaonic\Laravel\Files\Support\Inputs;
use Pharaonic\Laravel\Files\Support\Key;
use Pharaonic\Laravel\Uploader\Models\Upload;

/**
 * The ordered files of a multiple fileable. Positions start at 1.
 *
 * active(), inactive(), reverse() and the type filters return read-only
 * views: they read a subset of the files and cannot change them.
 *
 * @implements IteratorAggregate<int, File>
 */
final class MultipleFiles extends Fileable implements IteratorAggregate, Countable
{
    use Filterable;

    /**
     * Add a file at the end, or at a position moving the following files down.
     */
    public function add(UploadedFile|Upload $input, ?int $position = null): File
    {
        return self::one($this->addMany([$input], $position));
    }

    /**
     * Add files at the end, or from a position, in the given order.
     *
     * @param  list<UploadedFile|Upload>  $inputs
     * @return Collection<int, File>
     */
    public function addMany(array $inputs, ?int $position = null): Collection
    {
        $this->assertWritable();

        if ($inputs === []) {
            return new Collection;
        }

        return $this->attachments()->add($this->definition, Inputs::of($this->definition, $inputs), $position);
    }

    /**
     * Add a file at position 1.
     */
    public function prepend(UploadedFile|Upload $input): File
    {
        return $this->add($input, 1);
    }

    /**
     * Replace every file with the given ones; an empty list clears the fileable.
     *
     * @param  list<UploadedFile|Upload>  $inputs
     * @return Collection<int, File>
     */
    public function set(array $inputs): Collection
    {
        $this->assertWritable();

        if ($inputs === []) {
            $this->clear();

            return new Collection;
        }

        return $this->attachments()->set($this->definition, Inputs::of($this->definition, $inputs));
    }

    /**
     * Detach every file.
     */
    public function clear(): self
    {
        $this->assertWritable();
        $this->attachments()->clear($this->definition);

        return $this;
    }

    /**
     * Activate every file.
     */
    public function enable(): self
    {
        $this->assertWritable();
        $this->attachments()->activate($this->name(), null, true);

        return $this;
    }

    /**
     * Deactivate every file. Files keep their positions.
     */
    public function disable(): self
    {
        $this->assertWritable();
        $this->attachments()->activate($this->name(), null, false);

        return $this;
    }

    /**
     * Order the files by a list of every file id.
     *
     * @param  array<int, int|string>  $ids
     */
    public function reorder(array $ids): self
    {
        $this->assertWritable();
        $this->attachments()->reorder($this->definition, $ids);

        return $this;
    }

    /**
     * The files, ordered by position (reversed by reverse()).
     *
     * @return Collection<int, File>
     */
    public function get(): Collection
    {
        $files = $this->attachments()->rows($this->name())->filter(function (File $file) {
            return ($this->active === null || $file->is_active === $this->active)
                && ($this->type === null || $file->type === $this->type);
        });

        return new Collection(array_values(($this->reversed ? $files->reverse() : $files)->all()));
    }

    public function exists(): bool
    {
        return $this->get()->isNotEmpty();
    }

    /**
     * @return int<0, max>
     */
    public function count(): int
    {
        return max(0, $this->get()->count());
    }

    public function first(): ?File
    {
        $file = $this->get()->first();

        return $file instanceof File ? $file : null;
    }

    public function last(): ?File
    {
        $file = $this->get()->last();

        return $file instanceof File ? $file : null;
    }

    /**
     * The file at a stored position, from 1; views return it only when it matches them.
     */
    public function at(int $position): ?File
    {
        $file = $this->get()->first(fn (File $file) => $file->position === $position);

        return $file instanceof File ? $file : null;
    }

    /**
     * A file of this fileable by its attachment id (not its upload id).
     */
    public function find(int|string $id): ?File
    {
        $file = $this->get()->first(fn (File $file) => Key::string($file->getKey()) === (string) $id);

        return $file instanceof File ? $file : null;
    }

    /**
     * @throws ModelNotFoundException
     */
    public function findOrFail(int|string $id): File
    {
        return $this->find($id) ?? throw (new ModelNotFoundException)->setModel(Config::model(), [$id]);
    }

    /**
     * @return ArrayIterator<int, File>
     */
    public function getIterator(): ArrayIterator
    {
        $files = [];

        foreach ($this->get() as $file) {
            $files[] = $file;
        }

        return new ArrayIterator($files);
    }
}
