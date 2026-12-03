<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Definitions;

/**
 * A fileable of any type. Select a type with images(), videos(), audios(),
 * documents(), archives() or mixed().
 */
final class File extends AbstractFile
{
    /**
     * Declare a fileable, which holds one file unless multiple() is called.
     */
    public static function make(string $name): self
    {
        return new self($name);
    }

    /**
     * Accept raster images only (JPEG, PNG, GIF, WebP, BMP, AVIF).
     */
    public function images(): Image
    {
        return $this->copyTo(new Image($this->name));
    }

    /**
     * Accept videos only.
     */
    public function videos(): Video
    {
        return $this->copyTo(new Video($this->name));
    }

    /**
     * Accept audio files only.
     */
    public function audios(): Audio
    {
        return $this->copyTo(new Audio($this->name));
    }

    /**
     * Accept documents only (PDF, office, OpenDocument, RTF, plain text and CSV).
     */
    public function documents(): Document
    {
        return $this->copyTo(new Document($this->name));
    }

    /**
     * Accept archives only (ZIP, 7z, RAR, tar, gzip, bzip2, xz).
     */
    public function archives(): Archive
    {
        return $this->copyTo(new Archive($this->name));
    }

    /**
     * Accept several types, each listed explicitly on the returned definition.
     */
    public function mixed(): MixedFile
    {
        return $this->copyTo(new MixedFile($this->name));
    }

    protected function type(): ?string
    {
        return null;
    }
}
