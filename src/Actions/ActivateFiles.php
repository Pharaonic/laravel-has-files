<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Actions;

use Illuminate\Database\Eloquent\Collection;
use Pharaonic\Laravel\Files\Events\FileActivated;
use Pharaonic\Laravel\Files\Events\FileDeactivated;
use Pharaonic\Laravel\Files\Models\File;
use Pharaonic\Laravel\Files\Support\Attachments;

/**
 * Activate or deactivate files; files already in that state are left alone.
 *
 * @internal
 */
final class ActivateFiles
{
    public function __construct(private Attachments $attachments)
    {
    }

    /**
     * @param  Collection<int, File>  $files
     */
    public function handle(string $name, Collection $files, bool $active): void
    {
        $owner = $this->attachments->owner();
        $changed = $files->filter(fn (File $file) => $file->is_active !== $active);

        if ($changed->isNotEmpty()) {
            $this->attachments->query($name)->whereKey($changed->modelKeys())->update(['is_active' => $active]);
        }

        foreach ($changed as $file) {
            $file->is_active = $active;
            $file->syncOriginalAttribute('is_active');
            $this->attachments->dispatch($active ? new FileActivated($owner, $file) : new FileDeactivated($owner, $file));
        }
    }
}
