<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Contracts;

use Pharaonic\Laravel\Files\Definitions\AbstractFile;

/**
 * A model with fileables. Implemented by models using the HasFiles concern.
 */
interface HasFilesContract
{
    /**
     * The fileables of the model. Names must not depend on the model's attributes.
     *
     * @return array<int, AbstractFile>
     */
    public function fileables(): array;
}
