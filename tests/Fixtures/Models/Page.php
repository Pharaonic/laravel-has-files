<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Model;
use Pharaonic\Laravel\Files\Concerns\HasFiles;
use Pharaonic\Laravel\Files\Contracts\HasFilesContract;
use Pharaonic\Laravel\Files\Definitions\File;

/**
 * An owner with a string key of its own (a slug, or a ULID), on any connection.
 *
 * @property string $id
 */
class Page extends Model implements HasFilesContract
{
    use HasFiles;

    /**
     * @var bool
     */
    public $incrementing = false;

    /**
     * @var string
     */
    protected $keyType = 'string';

    /**
     * @var array<int, string>
     */
    protected $guarded = [];

    public function fileables(): array
    {
        return [File::make('docs')->multiple()];
    }
}
