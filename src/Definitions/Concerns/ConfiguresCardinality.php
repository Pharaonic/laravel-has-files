<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Definitions\Concerns;

use Pharaonic\Laravel\Files\Concerns\HasCardinalitySettings;

/*
 * Deprecated since 10.1.0: the trait moved to Pharaonic\Laravel\Files\Concerns\HasCardinalitySettings.
 * The old name keeps working on every release of this line.
 */
class_alias(HasCardinalitySettings::class, __NAMESPACE__.'\ConfiguresCardinality');
