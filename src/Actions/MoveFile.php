<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Actions;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use InvalidArgumentException;
use Pharaonic\Laravel\Files\Models\File;
use Pharaonic\Laravel\Files\Support\Attachments;
use Pharaonic\Laravel\Files\Support\Config;
use Pharaonic\Laravel\Files\Support\Key;

/**
 * Move one file of a multiple fileable to a position, from 1 to the number of files.
 *
 * @internal
 */
final class MoveFile
{
    public function __construct(private Attachments $attachments)
    {
    }

    /**
     * @throws ModelNotFoundException when the file was removed since it was read.
     */
    public function handle(File $file, int $position): void
    {
        $current = Key::ints($this->attachments->fresh($file->name)->modelKeys());
        $id = Key::int($file->getKey());

        if (! in_array($id, $current, true)) {
            throw (new ModelNotFoundException)->setModel(Config::model(), [$id]);
        }

        if ($position < 1 || $position > count($current)) {
            throw new InvalidArgumentException('The position must be between 1 and '.count($current).'.');
        }

        $order = array_values(array_diff($current, [$id]));
        array_splice($order, $position - 1, 0, [$id]);

        (new OrderFiles($this->attachments))->handle($file->name, $order);
    }
}
