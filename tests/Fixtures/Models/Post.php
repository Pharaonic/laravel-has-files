<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Pharaonic\Laravel\Files\Concerns\HasFiles;
use Pharaonic\Laravel\Files\Contracts\HasFilesContract;
use Pharaonic\Laravel\Files\Definitions\File;

/**
 * A soft-deleting owner with a fileable left out of $fillable.
 *
 * @property int $id
 * @property string $title
 */
class Post extends Model implements HasFilesContract
{
    use HasFiles;
    use SoftDeletes;

    /**
     * @var array<int, string>
     */
    protected $fillable = ['title', 'image', 'files_list'];

    public function fileables(): array
    {
        return [
            File::make('image')->images()->keepReplacedUploads(),
            File::make('files_list')->multiple()->keepUploads(),
            File::make('secret'),
        ];
    }
}
