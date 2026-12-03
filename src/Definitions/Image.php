<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Definitions;

use Pharaonic\Laravel\Files\Support\MimeTypes;
use Pharaonic\Laravel\Uploader\Processing\Image as ImageOptions;

/**
 * A fileable of raster images. Images are stored as they are unless
 * processing is asked for; the Uploader processes them while they upload.
 */
final class Image extends AbstractFile
{
    private ?ImageOptions $options = null;

    /**
     * Fit the image into a maximum size, keeping its ratio. It is never enlarged unless $upscale.
     */
    public function resize(?int $maxWidth = null, ?int $maxHeight = null, bool $upscale = false): self
    {
        $this->options = $this->options()->resize($maxWidth, $maxHeight, $upscale);

        return $this;
    }

    /**
     * Re-encode at a quality from 1 to 100 (JPEG, WebP and AVIF).
     */
    public function compress(int $quality): self
    {
        $this->options = $this->options()->compress($quality);

        return $this;
    }

    /**
     * Store the image as jpg, png, gif, webp or avif.
     */
    public function convert(string $format): self
    {
        $this->options = $this->options()->convert($format);

        return $this;
    }

    /**
     * Make a thumbnail, of the Uploader's configured size when no size is given.
     */
    public function thumbnail(?int $width = null, ?int $height = null, bool $ratio = true): self
    {
        $this->options = $this->options()->thumbnail($width, $height, $ratio);

        return $this;
    }

    /**
     * Cancel an earlier thumbnail() call.
     */
    public function withoutThumbnail(): self
    {
        $this->options = $this->options()->withoutThumbnail();

        return $this;
    }

    /**
     * Keep the original upload next to the processed one.
     */
    public function preserveOriginal(bool $preserve = true): self
    {
        $this->options = $this->options()->preserveOriginal($preserve);

        return $this;
    }

    protected function type(): string
    {
        return MimeTypes::IMAGE;
    }

    protected function processing(): ?ImageOptions
    {
        if ($this->options === null) {
            return null;
        }

        return $this->options->edits() || $this->options->toArray()['thumbnail'] !== false ? $this->options : null;
    }

    private function options(): ImageOptions
    {
        return $this->options ?? ImageOptions::make();
    }
}
