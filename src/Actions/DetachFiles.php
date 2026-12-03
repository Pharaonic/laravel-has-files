<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Actions;

use Illuminate\Database\Eloquent\Collection;
use Pharaonic\Laravel\Files\Definitions\AbstractFile;
use Pharaonic\Laravel\Files\Events\FileDetached;
use Pharaonic\Laravel\Files\Models\File;
use Pharaonic\Laravel\Files\Support\Attachments;
use Pharaonic\Laravel\Files\Support\Resolve;
use Pharaonic\Laravel\Files\Support\UploadUsage;
use Pharaonic\Laravel\Uploader\Models\Upload;

/**
 * Delete attachment rows. An upload a row created is deleted after the commit,
 * once no file of any model uses it, unless the fileable keeps its uploads or
 * the caller keeps them (a replacement under keepReplacedUploads()).
 *
 * @internal
 */
final class DetachFiles
{
    public function __construct(private Attachments $attachments) {}

    /**
     * @param  Collection<int, File>  $files
     */
    public function handle(Collection $files, ?AbstractFile $definition, bool $keepUploads = false): void
    {
        if ($files->isEmpty()) {
            return;
        }

        $owner = $this->attachments->owner();
        $this->attachments->query()->whereKey($files->modelKeys())->delete();

        foreach ($files as $file) {
            $file->exists = false;
            $this->attachments->dispatch(new FileDetached($owner, $file));

            if ($file->owns_upload && ! $keepUploads && ! ($definition?->keepsUploads() ?? false)) {
                $id = $file->upload_id;
                Resolve::transactions()->afterCommit($this->attachments->connection(), fn () => Attachments::quietly(fn () => self::deleteUnused($id)));
            }
        }
    }

    private static function deleteUnused(int $id): void
    {
        (new Upload)->getConnection()->transaction(function () use ($id) {
            $query = Upload::query()->whereKey($id);
            $query->getQuery()->lockForUpdate();
            $upload = $query->first();

            if ($upload instanceof Upload && ! UploadUsage::exists($id)) {
                $upload->delete();
            }
        });
    }
}
