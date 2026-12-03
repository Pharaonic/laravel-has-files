<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Concerns;

use Closure;
use LogicException;
use Pharaonic\Laravel\Files\Support\MimeTypes;

/**
 * Read-only views of a multiple fileable: by activation, by file type, or in
 * reverse order. A view reads a subset of the files and cannot change them.
 *
 * @internal Used by MultipleFiles.
 */
trait Filterable
{
    private ?bool $active = null;

    private ?string $type = null;

    private bool $reversed = false;

    private bool $view = false;

    /**
     * A read-only view of the active files.
     */
    public function active(): self
    {
        return $this->view(fn (self $view) => $view->active = true);
    }

    /**
     * A read-only view of the inactive files.
     */
    public function inactive(): self
    {
        return $this->view(fn (self $view) => $view->active = false);
    }

    /**
     * A read-only view in reverse order. Positions do not change.
     */
    public function reverse(): self
    {
        return $this->view(fn (self $view) => $view->reversed = ! $view->reversed);
    }

    /**
     * A read-only view of the image files.
     */
    public function images(): self
    {
        return $this->ofType(MimeTypes::IMAGE);
    }

    /**
     * A read-only view of the video files.
     */
    public function videos(): self
    {
        return $this->ofType(MimeTypes::VIDEO);
    }

    /**
     * A read-only view of the audio files.
     */
    public function audios(): self
    {
        return $this->ofType(MimeTypes::AUDIO);
    }

    /**
     * A read-only view of the document files.
     */
    public function documents(): self
    {
        return $this->ofType(MimeTypes::DOCUMENT);
    }

    /**
     * A read-only view of the archive files.
     */
    public function archives(): self
    {
        return $this->ofType(MimeTypes::ARCHIVE);
    }

    private function ofType(string $type): self
    {
        return $this->view(fn (self $view) => $view->type = $type);
    }

    /**
     * @param  Closure(self): mixed  $configure
     */
    private function view(Closure $configure): self
    {
        $view = clone $this;
        $view->view = true;
        $configure($view);

        return $view;
    }

    /**
     * @throws LogicException on a read-only view.
     */
    private function assertWritable(): void
    {
        if ($this->view) {
            throw new LogicException('This view of the ['.$this->name().'] fileable is read-only; change the files through the fileable itself.');
        }
    }
}
