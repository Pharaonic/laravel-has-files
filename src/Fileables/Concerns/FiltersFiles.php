<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Fileables\Concerns;

use Pharaonic\Laravel\Files\Concerns\Filterable;

/*
 * Deprecated since 12.1.0: the trait moved to Pharaonic\Laravel\Files\Concerns\Filterable.
 * The old name keeps working on every release of this line.
 */
class_alias(Filterable::class, __NAMESPACE__.'\FiltersFiles');
