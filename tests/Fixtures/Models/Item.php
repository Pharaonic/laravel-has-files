<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Pharaonic\Laravel\Files\Concerns\HasFiles;
use Pharaonic\Laravel\Files\Contracts\HasFilesContract;
use Pharaonic\Laravel\Files\Definitions\File;

/**
 * An owner with a UUID key.
 *
 * @property string $id
 */
class Item extends Model implements HasFilesContract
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

    protected static function boot()
    {
        parent::boot();

        static::creating(function (Item $item) {
            $item->setAttribute($item->getKeyName(), Str::uuid()->toString());
        });
    }

    public function fileables(): array
    {
        return [
            File::make('photo')->images(),
            File::make('docs')->multiple(),
        ];
    }
}
