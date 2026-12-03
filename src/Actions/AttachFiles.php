<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Actions;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\ValidationException;
use Pharaonic\Laravel\Files\Definitions\AbstractFile;
use Pharaonic\Laravel\Files\Events\FileAttached;
use Pharaonic\Laravel\Files\Models\File;
use Pharaonic\Laravel\Files\Support\Attachments;
use Pharaonic\Laravel\Files\Support\Config;
use Pharaonic\Laravel\Files\Support\Key;
use Pharaonic\Laravel\Files\Support\Resolve;
use Pharaonic\Laravel\Uploader\Facades\Uploader;
use Pharaonic\Laravel\Uploader\Models\Upload;

/**
 * Attach checked files after the existing ones, from a position when given.
 *
 * @internal
 */
final class AttachFiles
{
    public function __construct(private Attachments $attachments)
    {
    }

    /**
     * @param  list<UploadedFile|Upload>  $inputs
     * @param  list<AbstractFile>  $types  the definition of each file, from AbstractFile::check()
     * @param  Collection<int, File>  $existing  the files kept in the fileable
     * @param  list<int>  $ownedUploads  ids of reused uploads that stay owned, from files replaced in this write
     * @return Collection<int, File>
     */
    public function handle(AbstractFile $definition, array $inputs, array $types, Collection $existing, ?int $position = null, array $ownedUploads = []): Collection
    {
        $model = Config::model();
        $owner = $this->attachments->owner();
        $next = $existing->count() + 1;
        $files = [];

        foreach ($this->store($definition, $inputs, $types, $ownedUploads) as [$upload, $owned]) {
            $file = (new $model)->forceFill([
                'fileable_type' => $owner->getMorphClass(),
                'fileable_id' => $owner->getKey(),
                'upload_id' => $upload->getKey(),
                'name' => $definition->name(),
                'position' => $next++,
                'is_active' => true,
                'owns_upload' => $owned,
                'meta' => null,
            ]);
            $file->save();
            $file->setRelation('upload', $upload);
            $file->setRelation('fileable', $owner);

            $files[] = $file;
            $this->attachments->dispatch(new FileAttached($owner, $file));
        }

        if ($position !== null && $position <= $existing->count()) {
            $order = Key::ints($existing->modelKeys());
            array_splice($order, $position - 1, 0, Key::ints(array_map(fn (File $file) => $file->getKey(), $files)));
            (new OrderFiles($this->attachments))->handle($definition->name(), $order, false);

            foreach ($files as $file) {
                $file->position = $position++;
                $file->syncOriginalAttribute('position');
            }
        }

        return new Collection($files);
    }

    /**
     * Store the new files through the Uploader and lock the reused uploads.
     *
     * @param  list<UploadedFile|Upload>  $inputs
     * @param  list<AbstractFile>  $types
     * @param  list<int>  $ownedUploads
     * @return list<array{0: Upload, 1: bool}> each upload, and whether Has Files owns it
     */
    private function store(AbstractFile $definition, array $inputs, array $types, array $ownedUploads): array
    {
        $connection = $this->attachments->connection();
        $uploads = [];

        foreach ($inputs as $index => $input) {
            if ($input instanceof Upload) {
                if (! $input->newQuery()->whereKey($input->getKey())->lockForUpdate()->exists()) {
                    $message = Lang::get('files::validation.missing_upload', ['attribute' => $definition->name()]);

                    throw ValidationException::withMessages([$definition->name() => is_string($message) ? $message : 'missing_upload']);
                }

                $uploads[] = [$input, in_array(Key::int($input->getKey()), $ownedUploads, true)];

                continue;
            }

            $upload = Uploader::upload($input, $definition->uploadOptions($types[$index]));

            if ($upload->getConnection()->getName() !== $connection->getName()) {
                // Stored on its own connection: delete it if this write rolls back.
                Resolve::transactions()->afterRollback($connection, fn () => Attachments::quietly(fn () => $upload->delete()));
            }

            $uploads[] = [$upload, true];
        }

        return $uploads;
    }
}
