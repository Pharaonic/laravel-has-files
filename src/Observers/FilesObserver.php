<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Observers;

use Illuminate\Database\Eloquent\Model;
use Pharaonic\Laravel\Files\Actions\CheckStagedFiles;
use Pharaonic\Laravel\Files\Actions\StageFiles;
use Pharaonic\Laravel\Files\Support\Attachments;
use Pharaonic\Laravel\Files\Support\Config;
use Pharaonic\Laravel\Files\Support\Declarations;
use Pharaonic\Laravel\Files\Support\StagedFiles;

/**
 * Saves and detaches the files of a HasFiles model through its events, so the
 * model keeps every Eloquent method as it is.
 *
 * @internal Registered by Concerns\HasFiles.
 */
final class FilesObserver
{
    /**
     * Take the assigned files out of the attributes and check them, before the
     * model is written.
     */
    public function saving(Model $model): void
    {
        (new StageFiles)->handle($model);
        (new CheckStagedFiles)->handle($model);
    }

    /**
     * Save the files assigned to the model.
     */
    public function saved(Model $model): void
    {
        $changes = StagedFiles::of($model);

        if ($changes === []) {
            return;
        }

        (new Attachments($model))->save($changes);
        StagedFiles::forget($model, $changes);
    }

    /**
     * A permanent delete detaches every file unless
     * `pharaonic.files.cleanup_on_force_delete` is off. A soft delete keeps
     * them unless `pharaonic.files.cleanup_on_soft_delete` is on.
     */
    public function deleted(Model $model): void
    {
        // A hard delete marks the model as gone; a soft delete keeps it existing.
        $soft = $model->exists;

        if ($soft ? ! Config::cleanupOnSoftDelete() : ! Config::cleanupOnForceDelete()) {
            return;
        }

        (new Attachments($model))->detachAll();
    }

    /**
     * A replica starts with no files: assigned files and the loaded relation stay on the original.
     */
    public function replicating(Model $replica): void
    {
        $replica->unsetRelation('files');

        foreach (array_keys(Declarations::all($replica)) as $name) {
            $replica->offsetUnset($name);
        }
    }
}
