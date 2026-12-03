<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Observers;

use Pharaonic\Laravel\Files\Exceptions\UploadInUseException;
use Pharaonic\Laravel\Files\Support\Key;
use Pharaonic\Laravel\Files\Support\UploadUsage;
use Pharaonic\Laravel\Uploader\Models\Upload;

/**
 * Refuses to delete, through Eloquent, an upload a file still uses.
 *
 * @internal Registered by FilesServiceProvider.
 */
final class UploadInUseObserver
{
    /**
     * @throws UploadInUseException
     */
    public function deleting(Upload $upload): void
    {
        if (UploadUsage::exists(Key::int($upload->getKey()))) {
            throw UploadInUseException::for($upload);
        }
    }
}
