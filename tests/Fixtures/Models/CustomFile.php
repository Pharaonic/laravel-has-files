<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Tests\Fixtures\Models;

use Pharaonic\Laravel\Files\Models\File;

class CustomFile extends File
{
    public function caption(): ?string
    {
        $caption = $this->meta->caption ?? null;

        return is_string($caption) ? $caption : null;
    }
}
