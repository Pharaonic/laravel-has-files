<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Model;
use Pharaonic\Laravel\Files\Concerns\HasFiles;
use Pharaonic\Laravel\Files\Contracts\HasFilesContract;
use Pharaonic\Laravel\Files\Definitions\Document;
use Pharaonic\Laravel\Files\Definitions\File;
use Pharaonic\Laravel\Files\Definitions\Image;

/**
 * @property int $id
 * @property string $name
 */
class Product extends Model implements HasFilesContract
{
    use HasFiles;

    /**
     * @var array<int, string>
     */
    protected $fillable = ['name', 'cover', 'gallery', 'attachments', 'media', 'album'];

    /**
     * @var array<int, \Pharaonic\Laravel\Files\Definitions\AbstractFile>
     */
    public static array $extra = [];

    public function fileables(): array
    {
        return array_merge([
            File::make('cover')->images()->fallback('https://example.com/cover.png'),
            File::make('gallery')->images()->multiple()->maxFiles(5),
            File::make('intro')->videos(),
            File::make('podcasts')->audios()->multiple(),
            File::make('manual')->documents()->accepts('application/pdf'),
            File::make('archives')->archives()->multiple(),
            File::make('attachments')->multiple(),
            File::make('media')->multiple()->maxFiles(6)->mixed()
                ->images(fn (Image $images) => $images->maxFiles(3))
                ->documents(fn (Document $documents) => $documents->accepts('application/pdf')),
            File::make('album')->images()->multiple()->appendOnUpdate(),
        ], static::$extra);
    }
}
