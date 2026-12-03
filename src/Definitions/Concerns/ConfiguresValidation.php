<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Definitions\Concerns;

use Pharaonic\Laravel\Files\Concerns\HasValidationSettings;

/*
 * Deprecated since 11.1.0: the trait moved to Pharaonic\Laravel\Files\Concerns\HasValidationSettings.
 * The old name keeps working on every release of this line.
 */
class_alias(HasValidationSettings::class, __NAMESPACE__.'\ConfiguresValidation');
