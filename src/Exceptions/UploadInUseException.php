<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Exceptions;

use Pharaonic\Laravel\Files\Support\Key;
use Pharaonic\Laravel\Uploader\Models\Upload;
use RuntimeException;

/**
 * An upload attached to a model was about to be deleted. Remove its files first.
 */
final class UploadInUseException extends RuntimeException
{
    public static function for(Upload $upload): self
    {
        return new self('Upload ['.Key::string($upload->getKey()).'] is attached to a model; remove the files that use it before deleting it.');
    }
}
