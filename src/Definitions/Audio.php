<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Definitions;

use Pharaonic\Laravel\Files\Support\MimeTypes;
use Pharaonic\Laravel\Uploader\Processing\Audio as AudioOptions;

/**
 * A fileable of audio files. Audio is stored as it is unless processing is
 * asked for; the Uploader then processes it with FFmpeg, on the queue by default.
 */
final class Audio extends AbstractFile
{
    private ?AudioOptions $options = null;

    /**
     * Store the audio as mp3, aac, m4a, ogg, opus, wav or flac.
     */
    public function convert(string $format): self
    {
        $this->options = $this->options()->convert($format);

        return $this;
    }

    /**
     * Encode at a bitrate in kbit/s.
     */
    public function bitrate(int $kilobits): self
    {
        $this->options = $this->options()->bitrate($kilobits);

        return $this;
    }

    public function sampleRate(int $hertz): self
    {
        $this->options = $this->options()->sampleRate($hertz);

        return $this;
    }

    public function channels(int $channels): self
    {
        $this->options = $this->options()->channels($channels);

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
        return MimeTypes::AUDIO;
    }

    protected function processing(): ?AudioOptions
    {
        return $this->options !== null && $this->options->processes() ? $this->options : null;
    }

    public function assertValid(): void
    {
        parent::assertValid();

        $this->options?->validate();
    }

    private function options(): AudioOptions
    {
        return $this->options ?? AudioOptions::make();
    }
}
