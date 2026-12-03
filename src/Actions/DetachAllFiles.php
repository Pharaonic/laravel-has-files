<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Actions;

use Illuminate\Database\Eloquent\Collection;
use Pharaonic\Laravel\Files\Support\Attachments;
use Pharaonic\Laravel\Files\Support\Declarations;

/**
 * Detach every file of the owner, of declared fileables or not, as its hard delete does.
 *
 * @internal
 */
final class DetachAllFiles
{
    public function __construct(private Attachments $attachments)
    {
    }

    public function handle(): void
    {
        $groups = [];

        foreach ($this->attachments->all() as $file) {
            $groups[$file->name][] = $file;
        }

        foreach ($groups as $name => $files) {
            $definition = Declarations::find($this->attachments->owner(), $name);
            (new DetachFiles($this->attachments))->handle(new Collection($files), $definition);
        }
    }
}
