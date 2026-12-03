<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Definitions;

use Pharaonic\Laravel\Files\Support\MimeTypes;
use Pharaonic\Laravel\Uploader\Processing\Video as VideoOptions;

/**
 * A fileable of videos. Videos are stored as they are unless processing is
 * asked for; the Uploader then processes them with FFmpeg, on the queue by default.
 */
final class Video extends AbstractFile
{
    private ?VideoOptions $options = null;

    /**
     * Make a thumbnail from the frame at $at seconds (clamped to the video), $width pixels wide.
     */
    public function thumbnail(?float $at = null, ?int $width = null): self
    {
        $this->options = $this->options()->thumbnail($at, $width);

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
     * Fit the video into a maximum size, keeping its ratio.
     */
    public function resize(?int $maxWidth = null, ?int $maxHeight = null): self
    {
        $this->options = $this->options()->resize($maxWidth, $maxHeight);

        return $this;
    }

    /**
     * Compress with a constant rate factor (lower is better quality).
     */
    public function compress(int $crf): self
    {
        $this->options = $this->options()->compress($crf);

        return $this;
    }

    /**
     * Encode with h264, h265, vp9 or av1.
     */
    public function codec(string $codec): self
    {
        $this->options = $this->options()->codec($codec);

        return $this;
    }

    /**
     * Store the video as mp4, mov, mkv or webm.
     */
    public function convert(string $format): self
    {
        $this->options = $this->options()->convert($format);

        return $this;
    }

    /**
     * Encode at a video bitrate in kbit/s, instead of compress().
     */
    public function bitrate(int $kilobits): self
    {
        $this->options = $this->options()->bitrate($kilobits);

        return $this;
    }

    public function frameRate(float $fps): self
    {
        $this->options = $this->options()->frameRate($fps);

        return $this;
    }

    /**
     * Remove the audio track.
     */
    public function mute(bool $mute = true): self
    {
        $this->options = $this->options()->mute($mute);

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

    /**
     * Process while uploading instead of on the queue; null follows the Uploader's config.
     */
    public function synchronous(?bool $synchronous = true): self
    {
        $this->options = $this->options()->synchronous($synchronous);

        return $this;
    }

    protected function type(): string
    {
        return MimeTypes::VIDEO;
    }

    protected function processing(): ?VideoOptions
    {
        return $this->options !== null && $this->options->processes() ? $this->options : null;
    }

    public function assertValid(): void
    {
        parent::assertValid();

        $this->options?->validate();
    }

    private function options(): VideoOptions
    {
        return $this->options ?? VideoOptions::make();
    }
}
