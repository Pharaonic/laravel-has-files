<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Events;

use Illuminate\Database\Eloquent\Model;

/**
 * The files of a multiple fileable changed order, through reorder() or a move.
 * Dispatched after the transaction of the change commits; adding a file at a
 * position or removing one dispatches FileAttached or FileDetached instead.
 */
final class FilesReordered
{
    public function __construct(
        public Model $owner,
        public string $name,
    ) {
    }
}
