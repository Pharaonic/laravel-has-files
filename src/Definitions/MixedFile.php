<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Definitions;

use Closure;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;
use Pharaonic\Laravel\Files\Models\File;
use Pharaonic\Laravel\Files\Support\MimeTypes;

/**
 * A fileable of several listed types sharing one order. A callback configures
 * each type's own limits, accepted MIME types and processing.
 */
final class MixedFile extends AbstractFile
{
    /**
     * The listed types, by type name.
     *
     * @var array<string, AbstractFile>
     */
    private array $types = [];

    /**
     * @param  (Closure(Image): mixed)|null  $configure
     */
    public function images(?Closure $configure = null): self
    {
        return $this->list(new Image($this->name), $configure);
    }

    /**
     * @param  (Closure(Video): mixed)|null  $configure
     */
    public function videos(?Closure $configure = null): self
    {
        return $this->list(new Video($this->name), $configure);
    }

    /**
     * @param  (Closure(Audio): mixed)|null  $configure
     */
    public function audios(?Closure $configure = null): self
    {
        return $this->list(new Audio($this->name), $configure);
    }

    /**
     * @param  (Closure(Document): mixed)|null  $configure
     */
    public function documents(?Closure $configure = null): self
    {
        return $this->list(new Document($this->name), $configure);
    }

    /**
     * @param  (Closure(Archive): mixed)|null  $configure
     */
    public function archives(?Closure $configure = null): self
    {
        return $this->list(new Archive($this->name), $configure);
    }

    public function definitionFor(string $mime): ?AbstractFile
    {
        $mime = strtolower($mime);
        $type = $this->types[(string) MimeTypes::typeOf($mime)] ?? null;

        return $type !== null && $this->takes($mime) && $type->takes($mime) ? $type : null;
    }

    public function assertValid(): void
    {
        parent::assertValid();

        if ($this->types === []) {
            throw new InvalidArgumentException('The ['.$this->name.'] mixed fileable must list at least one type.');
        }

        foreach ($this->types as $type) {
            $type->assertValid();
        }
    }

    protected function type(): ?string
    {
        return null;
    }

    protected function countErrors(array $types, Collection $kept): array
    {
        $errors = [];

        foreach ($this->types as $name => $type) {
            if ($type->maxFiles === null) {
                continue;
            }

            $count = $kept->filter(fn (File $file) => $file->type === $name)->count()
                + count(array_filter($types, fn (AbstractFile $added) => $added === $type));

            if ($count > $type->maxFiles) {
                $errors[] = self::message('max_type_files', $this->name, ['max' => (string) $type->maxFiles, 'type' => $name]);
            }
        }

        return $errors;
    }

    /**
     * Add a type, or configure it again when it is already listed.
     *
     * @template T of AbstractFile
     *
     * @param  T  $definition
     * @param  (Closure(T): mixed)|null  $configure
     */
    private function list(AbstractFile $definition, ?Closure $configure): self
    {
        $name = (string) $definition->type();
        $listed = $this->types[$name] ?? null;

        if ($listed instanceof $definition) {
            $definition = $listed;
        } else {
            $this->types[$name] = $definition->asBranch();
        }

        if ($configure !== null) {
            $configure($definition);
        }

        return $this;
    }
}
