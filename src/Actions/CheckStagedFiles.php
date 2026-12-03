<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Actions;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Pharaonic\Laravel\Files\Support\Attachments;
use Pharaonic\Laravel\Files\Support\Declarations;
use Pharaonic\Laravel\Files\Support\Inputs;
use Pharaonic\Laravel\Files\Support\StagedFiles;

/**
 * Check the assigned files before the model is written, so a file that fails
 * its fileable's rules stops the save before the model row changes. SaveFiles
 * checks them again under the owner lock.
 *
 * @internal
 */
final class CheckStagedFiles
{
    /**
     * @throws \Illuminate\Validation\ValidationException when a file fails its fileable's checks.
     */
    public function handle(Model $model): void
    {
        foreach (StagedFiles::of($model) as $name => $value) {
            $definition = Declarations::get($model, $name);
            $inputs = Inputs::of($definition, $value);

            if ($inputs === []) {
                continue;
            }

            $existing = $model->exists && $definition->appendsOnUpdate()
                ? (new Attachments($model))->fresh($name)
                : new Collection;

            $definition->check($inputs, $existing, $model);
        }
    }
}
