<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Definitions\Concerns;

use Pharaonic\Laravel\Files\Concerns\CanCheckFiles;

/*
 * Deprecated since 12.1.0: the trait moved to Pharaonic\Laravel\Files\Concerns\CanCheckFiles.
 * The old name keeps working on every release of this line.
 */
class_alias(CanCheckFiles::class, __NAMESPACE__.'\ChecksFiles');
