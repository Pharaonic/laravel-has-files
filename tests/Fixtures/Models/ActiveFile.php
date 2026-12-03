<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Builder;
use Pharaonic\Laravel\Files\Models\File;

/**
 * A custom file model whose global scope hides inactive files.
 */
class ActiveFile extends File
{
    protected static function boot()
    {
        parent::boot();

        static::addGlobalScope('active', fn (Builder $query) => $query->where('is_active', true));
    }
}
