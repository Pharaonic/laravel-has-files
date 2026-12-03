<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Definitions\Concerns;

use Pharaonic\Laravel\Files\Concerns\HasLifecycleSettings;

/*
 * Deprecated since 11.1.0: the trait moved to Pharaonic\Laravel\Files\Concerns\HasLifecycleSettings.
 * The old name keeps working on every release of this line.
 */
class_alias(HasLifecycleSettings::class, __NAMESPACE__.'\ConfiguresLifecycle');
