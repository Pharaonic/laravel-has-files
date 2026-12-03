<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Definitions;

use Pharaonic\Laravel\Files\Support\MimeTypes;

/**
 * A fileable of documents: PDF, office, OpenDocument, RTF, plain text and CSV.
 */
final class Document extends AbstractFile
{
    protected function type(): string
    {
        return MimeTypes::DOCUMENT;
    }
}
