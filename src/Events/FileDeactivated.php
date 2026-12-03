<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Events;

use Illuminate\Database\Eloquent\Model;
use Pharaonic\Laravel\Files\Models\File;

/**
 * A file was deactivated. Dispatched once per file, after the transaction of the change commits.
 */
final class FileDeactivated
{
    public function __construct(
        public Model $owner,
        public File $file,
    ) {
    }
}
