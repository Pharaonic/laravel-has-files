<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Actions;

use Illuminate\Database\Eloquent\Model;
use Pharaonic\Laravel\Files\Support\Declarations;
use Pharaonic\Laravel\Files\Support\StagedFiles;

/**
 * Move the values assigned to fileables out of the model's attributes, so they
 * are never written as columns, and keep them until the files are saved.
 *
 * @internal
 */
final class StageFiles
{
    /**
     * @throws \InvalidArgumentException when a value does not fit its fileable.
     */
    public function handle(Model $model): void
    {
        $attributes = $model->getAttributes();

        foreach (array_keys(Declarations::all($model)) as $name) {
            if (! array_key_exists($name, $attributes)) {
                continue;
            }

            StagedFiles::stage($model, $name, $attributes[$name]);
            $model->offsetUnset($name);
        }
    }
}
