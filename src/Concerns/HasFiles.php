<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Pharaonic\Laravel\Files\Fileables\MultipleFiles;
use Pharaonic\Laravel\Files\Fileables\SingleFile;
use Pharaonic\Laravel\Files\Observers\FilesObserver;
use Pharaonic\Laravel\Files\Support\Config;
use Pharaonic\Laravel\Files\Support\Declarations;
use Pharaonic\Laravel\Files\Support\EventSwitch;

/**
 * Gives a model the fileables it declares in fileables(). file('name') returns
 * a fileable's handler; a value assigned to a fileable is saved with the model.
 * No model method is overridden: saving and deleting run through FilesObserver.
 *
 * @mixin Model
 */
trait HasFiles
{
    /**
     * observe() makes an instance, which Laravel 13 refuses while the model boots.
     */
    public static function bootHasFiles(): void
    {
        static::whenBooted(fn () => static::observe(FilesObserver::class));
    }

    /**
     * Run the callback without dispatching Has Files events, for every model.
     * Changes made inside stay silent even when their transaction commits
     * later. Scopes nest, and events come back even when the callback throws.
     * Eloquent's own model events are not affected.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function withoutFileEvents(callable $callback): mixed
    {
        return EventSwitch::suppress($callback);
    }

    /**
     * @return array<int, \Pharaonic\Laravel\Files\Definitions\AbstractFile>
     */
    public function fileables(): array
    {
        return [];
    }

    /**
     * Every attached file of the model, of every fileable, with its upload and
     * the upload's thumbnail, so with('files') reads every fileable of a list
     * in three queries. Global scopes of a custom file model are ignored, as
     * in every Has Files query.
     *
     * @return \Illuminate\Database\Eloquent\Relations\MorphMany<\Pharaonic\Laravel\Files\Models\File, $this>
     */
    public function files()
    {
        $relation = $this->morphMany(Config::model(), 'fileable');
        $relation->getQuery()->withoutGlobalScopes()->with('upload.thumbnail');

        return $relation;
    }

    /**
     * The handler of a fileable.
     *
     * @throws \InvalidArgumentException when the model declares no such fileable.
     */
    public function file(string $name): SingleFile|MultipleFiles
    {
        $definition = Declarations::get($this, $name);

        return $definition->isMultiple() ? new MultipleFiles($this, $definition) : new SingleFile($this, $definition);
    }

    /**
     * Models with at least one file in the fileable.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWhereHasFile(Builder $query, string $name, bool $activeOnly = false): Builder
    {
        return $query->whereHas('files', function (Builder $files) use ($name, $activeOnly) {
            $files->where('name', $name);

            if ($activeOnly) {
                $files->where('is_active', true);
            }
        });
    }

    /**
     * Models with no file in the fileable.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWhereDoesntHaveFile(Builder $query, string $name): Builder
    {
        return $query->whereDoesntHave('files', fn (Builder $files) => $files->where('name', $name));
    }
}
