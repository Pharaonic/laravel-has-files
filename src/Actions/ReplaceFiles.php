<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Actions;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Pharaonic\Laravel\Files\Definitions\AbstractFile;
use Pharaonic\Laravel\Files\Models\File;
use Pharaonic\Laravel\Files\Support\Attachments;
use Pharaonic\Laravel\Files\Support\Key;
use Pharaonic\Laravel\Uploader\Models\Upload;

/**
 * Detach the current files of a fileable, then attach checked ones. The replaced
 * uploads are kept when the fileable keeps replaced uploads.
 *
 * @internal
 */
final class ReplaceFiles
{
    public function __construct(private Attachments $attachments)
    {
    }

    /**
     * @param  list<UploadedFile|Upload>  $inputs
     * @param  list<AbstractFile>  $types  the definition of each file, from AbstractFile::check()
     * @return Collection<int, File>
     */
    public function handle(AbstractFile $definition, array $inputs, array $types): Collection
    {
        $current = $this->attachments->fresh($definition->name());
        // An upload given again keeps the ownership its replaced file had, so it is still cleaned up later.
        $owned = Key::ints($current->filter(fn (File $file) => (bool) $file->owns_upload)->pluck('upload_id'));

        (new DetachFiles($this->attachments))->handle($current, $definition, $definition->keepsReplacedUploads());

        return (new AttachFiles($this->attachments))->handle($definition, $inputs, $types, new Collection, null, $owned);
    }
}
