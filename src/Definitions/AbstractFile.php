<?php

namespace Pharaonic\Laravel\Files\Definitions;

use InvalidArgumentException;
use LogicException;
use Pharaonic\Laravel\Files\Definitions\Concerns\ChecksFiles;
use Pharaonic\Laravel\Files\Definitions\Concerns\ConfiguresCardinality;
use Pharaonic\Laravel\Files\Definitions\Concerns\ConfiguresLifecycle;
use Pharaonic\Laravel\Files\Definitions\Concerns\ConfiguresStorage;
use Pharaonic\Laravel\Files\Definitions\Concerns\ConfiguresValidation;
use Pharaonic\Laravel\Files\Support\MimeTypes;

/**
 * The settings every fileable shares: cardinality, limits, accepted types,
 * validation, storage and lifecycle.
 */
abstract class AbstractFile
{
    use ChecksFiles;
    use ConfiguresCardinality;
    use ConfiguresLifecycle;
    use ConfiguresStorage;
    use ConfiguresValidation;

    protected string $name;

    /**
     * Whether this definition configures one type of a mixed field.
     */
    protected bool $branch = false;

    /**
     * @internal Use File::make().
     *
     * @throws InvalidArgumentException if the name is not a valid fileable name.
     */
    final public function __construct(string $name)
    {
        if (preg_match('/^[A-Za-z][A-Za-z0-9_]{0,99}$/', $name) !== 1) {
            throw new InvalidArgumentException('The fileable name ['.$name.'] must start with a letter and contain only letters, digits and underscores (100 at most).');
        }

        $this->name = $name;
    }

    /**
     * @internal
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * The definition that takes a file of this MIME type, or null when none does.
     *
     * @internal
     */
    public function definitionFor(string $mime): ?AbstractFile
    {
        return $this->takes(strtolower($mime)) ? $this : null;
    }

    /**
     * Check that the settings fit together.
     *
     * @internal
     *
     * @throws InvalidArgumentException
     */
    public function assertValid(): void
    {
        if ($this->maxFiles !== null && ! $this->multiple && ! $this->branch) {
            throw new InvalidArgumentException('The ['.$this->name.'] fileable holds one file: maxFiles() needs multiple().');
        }

        $type = $this->type();

        foreach ($this->accepts as $pattern) {
            if ($type !== null && ! MimeTypes::patternFits($pattern, $type)) {
                throw new InvalidArgumentException('The ['.$this->name.'] fileable accepts '.$type.' files only, so it cannot accept ['.$pattern.'].');
            }
        }
    }

    /**
     * The file type this definition is restricted to, or null for any type.
     */
    abstract protected function type(): ?string;

    /**
     * Whether a MIME type passes the type and the accepted MIME types.
     */
    protected function takes(string $mime): bool
    {
        $type = $this->type();

        return ($type === null || MimeTypes::belongsTo($mime, $type))
            && ($this->accepts === [] || MimeTypes::matches($mime, $this->accepts));
    }

    /**
     * Copy the shared settings onto a definition of another type.
     *
     * @template T of AbstractFile
     *
     * @param  T  $target
     * @return T
     */
    protected function copyTo(AbstractFile $target): AbstractFile
    {
        $target->multiple = $this->multiple;
        $target->maxSize = $this->maxSize;
        $target->maxFiles = $this->maxFiles;
        $target->accepts = $this->accepts;
        $target->rules = $this->rules;
        $target->validators = $this->validators;
        $target->reuseAuthorizer = $this->reuseAuthorizer;
        $target->disk = $this->disk;
        $target->path = $this->path;
        $target->visibility = $this->visibility;
        $target->duplicates = $this->duplicates;
        $target->fallback = $this->fallback;
        $target->keepUploads = $this->keepUploads;
        $target->appendOnUpdate = $this->appendOnUpdate;

        return $target;
    }

    /**
     * Mark this definition as one type of a mixed fileable.
     */
    protected function asBranch(): static
    {
        $this->branch = true;

        return $this;
    }

    /**
     * @throws LogicException when the setting belongs to the whole fileable, not to one of its types.
     */
    protected function assertField(string $method): void
    {
        if ($this->branch) {
            throw new LogicException('The '.$method.'() setting applies to the whole ['.$this->name.'] field, not to one of its types.');
        }
    }
}
