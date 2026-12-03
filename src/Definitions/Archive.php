<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Definitions;

use Pharaonic\Laravel\Files\Support\MimeTypes;

/**
 * A fileable of archives: ZIP, 7z, RAR, tar, gzip, bzip2 and xz.
 */
final class Archive extends AbstractFile
{
    protected function type(): string
    {
        return MimeTypes::ARCHIVE;
    }
}
