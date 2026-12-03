<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Concerns;

use InvalidArgumentException;

/**
 * The number of files a fileable holds.
 *
 * @internal Used by AbstractFile.
 */
trait HasCardinalitySettings
{
    protected bool $multiple = false;

    protected ?int $maxFiles = null;

    /**
     * Accept several files. The files are kept in order.
     */
    public function multiple(): static
    {
        $this->assertField('multiple');
        $this->multiple = true;

        return $this;
    }

    /**
     * Accept one file, the default.
     */
    public function single(): static
    {
        $this->assertField('single');
        $this->multiple = false;

        return $this;
    }

    /**
     * The most files a multiple field holds, active or not.
     */
    public function maxFiles(int $count): static
    {
        if ($count < 1) {
            throw new InvalidArgumentException('The maximum number of files must be at least 1.');
        }

        $this->maxFiles = $count;

        return $this;
    }

    /**
     * @internal
     */
    public function isMultiple(): bool
    {
        return $this->multiple;
    }
}
