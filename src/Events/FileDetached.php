<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Events;

use Illuminate\Database\Eloquent\Model;
use Pharaonic\Laravel\Files\Models\File;

/**
 * A file was detached: removed, replaced, cleared, or its owner deleted. Dispatched once per file, after the transaction of the change commits.
 */
final class FileDetached
{
    public function __construct(
        public Model $owner,
        public File $file,
    ) {
    }
}
