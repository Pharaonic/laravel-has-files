<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Pharaonic\Laravel\Files\Support\Config;

/**
 * What happens to files on update and removal, and what shows when there is none.
 *
 * @internal Used by AbstractFile.
 */
trait HasLifecycleSettings
{
    protected string|Closure|null $fallback = null;

    protected bool $keepUploads = false;

    protected ?bool $keepReplacedUploads = null;

    protected bool $appendOnUpdate = false;

    /**
     * A URL shown when the field is empty, or a callback receiving the owner and returning one.
     */
    public function fallback(string|Closure $url): static
    {
        $this->assertField('fallback');
        $this->fallback = $url;

        return $this;
    }

    /**
     * Keep the uploads this field created when their files are removed.
     */
    public function keepUploads(bool $keep = true): static
    {
        $this->assertField('keepUploads');
        $this->keepUploads = $keep;

        return $this;
    }

    /**
     * Keep the uploads this field created when their files are replaced, unlinked
     * from the model. Without a call, `pharaonic.files.keep_replaced_uploads`
     * decides, and it deletes them by default.
     */
    public function keepReplacedUploads(bool $keep = true): static
    {
        $this->assertField('keepReplacedUploads');
        $this->keepReplacedUploads = $keep;

        return $this;
    }

    /**
     * Add the files given on save() or update() to the existing ones instead of replacing them.
     */
    public function appendOnUpdate(): static
    {
        $this->assertField('appendOnUpdate');
        $this->appendOnUpdate = true;

        return $this;
    }

    /**
     * Replace the existing files with the ones given on save() or update(), the default.
     */
    public function replaceOnUpdate(): static
    {
        $this->assertField('replaceOnUpdate');
        $this->appendOnUpdate = false;

        return $this;
    }

    /**
     * @internal
     */
    public function keepsUploads(): bool
    {
        return $this->keepUploads;
    }

    /**
     * @internal
     */
    public function keepsReplacedUploads(): bool
    {
        return $this->keepReplacedUploads ?? Config::keepReplacedUploads();
    }

    /**
     * @internal
     */
    public function appendsOnUpdate(): bool
    {
        return $this->appendOnUpdate;
    }

    /**
     * The URL to show when the fileable is empty.
     *
     * @internal
     */
    public function fallbackUrl(Model $owner): ?string
    {
        $fallback = $this->fallback instanceof Closure ? ($this->fallback)($owner) : $this->fallback;

        return is_string($fallback) ? $fallback : null;
    }
}
