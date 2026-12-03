<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Concerns;

use Closure;
use InvalidArgumentException;

/**
 * The checks every new file passes: size, MIME types, rules, callbacks and reuse.
 *
 * @internal Used by AbstractFile.
 */
trait HasValidationSettings
{
    protected ?int $maxSize = null;

    /**
     * @var list<string>
     */
    protected array $accepts = [];

    /**
     * @var array<mixed>
     */
    protected array $rules = [];

    /**
     * @var list<Closure>
     */
    protected array $validators = [];

    protected ?Closure $reuseAuthorizer = null;

    protected bool $duplicates = false;

    /**
     * The largest file accepted, in bytes.
     */
    public function maxSize(int $bytes): static
    {
        if ($bytes < 1) {
            throw new InvalidArgumentException('The maximum size must be at least 1 byte.');
        }

        $this->maxSize = $bytes;

        return $this;
    }

    /**
     * Accept only these MIME types (`type/subtype` or `type/*`), detected from the file's content.
     */
    public function accepts(string ...$mimes): static
    {
        if ($mimes === []) {
            throw new InvalidArgumentException('Give at least one MIME type to accept.');
        }

        foreach ($mimes as $mime) {
            $mime = strtolower(trim($mime));

            if (preg_match('#^[a-z0-9][a-z0-9.+-]*/(\*|[a-z0-9][a-z0-9.+-]*)$#', $mime) !== 1) {
                throw new InvalidArgumentException('The MIME type ['.$mime.'] is not valid.');
            }

            $this->accepts[] = $mime;
        }

        $this->accepts = array_values(array_unique($this->accepts));

        return $this;
    }

    /**
     * Laravel validation rules applied to each new uploaded file.
     *
     * @param  array<mixed>|string  $rules
     */
    public function rules(array|string $rules): static
    {
        $this->rules = array_merge($this->rules, is_string($rules) ? explode('|', $rules) : $rules);

        return $this;
    }

    /**
     * Validate each file with a callback receiving the UploadedFile or Upload
     * and the owner model. Throw a ValidationException, or return false, to reject it.
     */
    public function validateUsing(Closure $callback): static
    {
        $this->validators[] = $callback;

        return $this;
    }

    /**
     * Decide whether an existing Upload may be attached, with a callback
     * receiving the Upload and the owner model and returning a bool.
     */
    public function authorizeReuse(Closure $callback): static
    {
        $this->assertField('authorizeReuse');
        $this->reuseAuthorizer = $callback;

        return $this;
    }

    /**
     * Allow the same Upload more than once in this field.
     */
    public function allowDuplicates(bool $allow = true): static
    {
        $this->assertField('allowDuplicates');
        $this->duplicates = $allow;

        return $this;
    }
}
