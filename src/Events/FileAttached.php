<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Events;

use Illuminate\Database\Eloquent\Model;
use Pharaonic\Laravel\Files\Models\File;

/**
 * A file was attached, by set(), add() or a save(). Dispatched once per file, after the transaction of the change commits.
 */
final class FileAttached
{
    public function __construct(
        public Model $owner,
        public File $file,
    ) {
    }
}
