<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Actions;

use Illuminate\Database\Eloquent\Collection;
use Pharaonic\Laravel\Files\Models\File;
use Pharaonic\Laravel\Files\Support\Attachments;
use Pharaonic\Laravel\Files\Support\Declarations;
use Pharaonic\Laravel\Files\Support\Key;

/**
 * Detach one file; the following files move up one position.
 *
 * @internal
 */
final class RemoveFile
{
    public function __construct(private Attachments $attachments)
    {
    }

    public function handle(File $file): void
    {
        $name = $file->name;

        if (! $this->attachments->query($name)->whereKey($file->getKey())->exists()) {
            return;
        }

        $definition = Declarations::find($this->attachments->owner(), $name);
        (new DetachFiles($this->attachments))->handle(new Collection([$file]), $definition);

        $order = Key::ints($this->attachments->query($name)->orderBy('position')->pluck('id'));
        (new OrderFiles($this->attachments))->handle($name, $order, false);
    }
}
