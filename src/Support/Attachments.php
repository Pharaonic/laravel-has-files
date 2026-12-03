<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Support;

use Closure;
use Exception;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use LogicException;
use Pharaonic\Laravel\Files\Actions\ActivateFiles;
use Pharaonic\Laravel\Files\Actions\AddFiles;
use Pharaonic\Laravel\Files\Actions\DetachAllFiles;
use Pharaonic\Laravel\Files\Actions\DetachFiles;
use Pharaonic\Laravel\Files\Actions\MoveFile;
use Pharaonic\Laravel\Files\Actions\RemoveFile;
use Pharaonic\Laravel\Files\Actions\ReorderFiles;
use Pharaonic\Laravel\Files\Actions\ReplaceFiles;
use Pharaonic\Laravel\Files\Actions\SaveFiles;
use Pharaonic\Laravel\Files\Definitions\AbstractFile;
use Pharaonic\Laravel\Files\Models\File;
use Pharaonic\Laravel\Uploader\Models\Upload;

/**
 * The files of one owner model: reads, and writes through the actions.
 *
 * Every write runs in a transaction on the files connection, which must be the
 * owner's, after locking the owner row, so writes to one owner never interleave,
 * even on an empty fileable. When uploads live on another connection, a
 * transaction there wraps the write, so the lock on a reused upload holds until
 * the files commit. Events and upload deletions wait for the commit.
 *
 * @internal
 */
final class Attachments
{
    public function __construct(private Model $owner) {}

    public function owner(): Model
    {
        return $this->owner;
    }

    // Reads

    /**
     * A query of the owner's files, of one fileable when a name is given. Global
     * scopes of a custom file model are ignored, so positions, counts and
     * deletes always see every row.
     *
     * @return Builder<File>
     */
    public function query(?string $name = null): Builder
    {
        $model = Config::model();
        $query = (new $model)->newQuery()->withoutGlobalScopes()
            ->where('fileable_type', $this->owner->getMorphClass())
            ->where('fileable_id', $this->owner->getKey());

        return $name === null ? $query : $query->where('name', $name);
    }

    /**
     * The files of a fileable by position, from the loaded `files` relation when there is one.
     *
     * @return Collection<int, File>
     */
    public function rows(string $name): Collection
    {
        if (! $this->owner->exists) {
            return new Collection;
        }

        $loaded = $this->owner->relationLoaded('files') ? $this->owner->getRelation('files') : null;

        if ($loaded instanceof Collection && $loaded->every(fn ($file) => $file instanceof File)) {
            $key = Key::string($this->owner->getKey());
            $rows = self::files(self::files($loaded)->filter(fn (File $file) => $file->name === $name && Key::string($file->fileable_id) === $key)->sortBy('position'));
            $rows->loadMissing('upload.thumbnail');
        } else {
            $rows = $this->fresh($name);
        }

        foreach ($rows as $row) {
            $row->setRelation('fileable', $this->owner);
        }

        return $rows;
    }

    /**
     * The files of a fileable read from the database, by position.
     *
     * @return Collection<int, File>
     */
    public function fresh(string $name): Collection
    {
        return self::files($this->query($name)->with('upload.thumbnail')->orderBy('position')->get());
    }

    /**
     * Every file of the owner, of declared fileables or not.
     *
     * @return Collection<int, File>
     */
    public function all(): Collection
    {
        return self::files($this->query()->get());
    }

    public function count(string $name): int
    {
        return $this->query($name)->count();
    }

    // Writes

    /**
     * @param  list<UploadedFile|Upload>  $inputs
     * @return Collection<int, File>
     */
    public function set(AbstractFile $definition, array $inputs): Collection
    {
        return $this->write(function () use ($definition, $inputs) {
            $types = $definition->check($inputs, new Collection, $this->owner);

            return (new ReplaceFiles($this))->handle($definition, $inputs, $types);
        });
    }

    /**
     * @param  list<UploadedFile|Upload>  $inputs
     * @return Collection<int, File>
     */
    public function add(AbstractFile $definition, array $inputs, ?int $position = null): Collection
    {
        return $this->write(fn () => (new AddFiles($this))->handle($definition, $inputs, $position));
    }

    public function clear(AbstractFile $definition): void
    {
        $this->write(fn () => (new DetachFiles($this))->handle($this->fresh($definition->name()), $definition));
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    public function save(array $changes): void
    {
        $this->write(fn () => (new SaveFiles($this))->handle($changes));
    }

    public function remove(File $file): void
    {
        $this->write(fn () => (new RemoveFile($this))->handle($file));
    }

    /**
     * Activate or deactivate files; null means every file of the fileable.
     *
     * @param  Collection<int, File>|null  $files
     */
    public function activate(string $name, ?Collection $files, bool $active): void
    {
        $this->write(fn () => (new ActivateFiles($this))->handle($name, $files ?? $this->fresh($name), $active));
    }

    /**
     * @param  array<string, mixed>|null  $meta
     */
    public function setMeta(File $file, ?array $meta): void
    {
        $this->write(function () use ($file, $meta) {
            $file->setAttribute('meta', $meta);
            $file->save();
        });
    }

    public function move(File $file, int $position): void
    {
        $this->assertOrdered($file->name);
        $this->write(fn () => (new MoveFile($this))->handle($file, $position));

        $file->position = $position;
        $file->syncOriginalAttribute('position');
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function reorder(AbstractFile $definition, array $ids): void
    {
        $this->assertOrdered($definition->name());
        $this->write(fn () => (new ReorderFiles($this))->handle($definition->name(), $ids));
    }

    /**
     * Runs inside the owner's delete transaction, so it takes no lock of its own.
     */
    public function detachAll(): void
    {
        $this->connection()->transaction(fn () => (new DetachAllFiles($this))->handle());
        $this->owner->unsetRelation('files');
    }

    // Transactions

    /**
     * The connection of the files table, which must be the owner's.
     *
     * @throws LogicException
     */
    public function connection(): Connection
    {
        $model = Config::model();
        $connection = (new $model)->getConnection();

        if ($connection->getName() !== $this->owner->getConnection()->getName()) {
            throw new LogicException('The files table is on the ['.$connection->getName().'] connection but ['.get_class($this->owner).'] uses ['.$this->owner->getConnection()->getName().']: Has Files needs both on one connection.');
        }

        return $connection;
    }

    /**
     * Dispatch an event once the transaction commits, unless events are off
     * or suppressed when the change is made.
     */
    public function dispatch(object $event): void
    {
        if (! EventSwitch::enabled()) {
            return;
        }

        Resolve::transactions()->afterCommit($this->connection(), fn () => Event::dispatch($event));
    }

    /**
     * Run a clean-up after a commit or rollback: a failure is reported, never thrown at the caller.
     */
    public static function quietly(Closure $callback): void
    {
        try {
            $callback();
        } catch (Exception $e) {
            Resolve::make(ExceptionHandler::class)->report($e);
        }
    }

    /**
     * Run a write in a transaction after locking the owner row, inside a
     * transaction on the uploads connection when it is another one.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    private function write(Closure $callback): mixed
    {
        if (! $this->owner->exists) {
            throw new LogicException('Save the ['.get_class($this->owner).'] model before changing its files directly, or assign the files and call save().');
        }

        $connection = $this->connection();
        $write = fn () => $connection->transaction(function () use ($callback) {
            $this->lockOwner();

            return $callback();
        });

        // On another connection, the uploads get a transaction of their own around
        // the write, so a reused upload stays locked until the files commit.
        $uploads = (new Upload)->getConnection();
        $result = $uploads->getName() === $connection->getName() ? $write() : $uploads->transaction($write);

        $this->owner->unsetRelation('files');

        return $result;
    }

    /**
     * @throws LogicException when the owner row is gone.
     */
    private function lockOwner(): void
    {
        $key = $this->owner->getKeyName();
        $locked = $this->owner->getConnection()->table($this->owner->getTable())
            ->where($key, $this->owner->getKey())->lockForUpdate()->first([$key]);

        if ($locked === null) {
            throw new LogicException('The ['.get_class($this->owner).'] model no longer exists.');
        }
    }

    /**
     * @throws LogicException when the fileable is not a declared multiple fileable.
     */
    private function assertOrdered(string $name): void
    {
        if (! (Declarations::find($this->owner, $name)?->isMultiple() ?? false)) {
            throw new LogicException('The ['.$name.'] fileable holds one file, so its file has no order to change.');
        }
    }

    /**
     * @param  iterable<mixed>  $items
     * @return Collection<int, File>
     */
    private static function files(iterable $items): Collection
    {
        $files = new Collection;

        foreach ($items as $item) {
            if ($item instanceof File) {
                $files->push($item);
            }
        }

        return $files;
    }
}
