<p align="center"><a href="https://pharaonic.dev/packages/laravel/has-files" target="_blank"><img src="https://raw.githubusercontent.com/Pharaonic/laravel-has-files/develop/docs/cover.webp"></a></p>

<p align="center">
  <a href="https://php.net" target="_blank"><img src="https://img.shields.io/static/v1?label=PHP&message=8.0%20|%208.1%20|%208.2&color=blue&style=flat-square" alt="PHP Version : 8.0 | 8.1 | 8.2"></a>
  <a href="https://laravel.com" target="_blank"><img src="https://img.shields.io/static/v1?label=Laravel&message=9.x&color=F05340&style=flat-square" alt="Laravel Version : 9.x"></a>
  <img src="https://img.shields.io/static/v1?label=License&message=MIT&color=brightgreen&style=flat-square" alt="License">
  <img src="https://github.com/Pharaonic/laravel-has-files/actions/workflows/build.yml/badge.svg?branch=9.x" alt="Build">
  <br>
  <a href="https://packagist.org/packages/Pharaonic/laravel-has-files" target="_blank"><img src="https://img.shields.io/static/v1?label=Packagist&message=pharaonic/laravel-has-files&color=blue&logo=packagist&logoColor=white" alt="Source"></a>
  <a href="https://packagist.org/packages/pharaonic/laravel-has-files" target="_blank"><img src="https://poser.pugx.org/pharaonic/laravel-has-files/v" alt="Packagist Version"></a>
  <a href="https://packagist.org/packages/pharaonic/laravel-has-files" target="_blank"><img src="https://poser.pugx.org/pharaonic/laravel-has-files/downloads" alt="Packagist Downloads"></a>
</p>

<h3 align="center">Attach images, videos, audio, documents and other files to Eloquent models.</h3>
<br>

## Installation

```bash
composer require pharaonic/laravel-has-files
php artisan migrate
```

Files are stored by [Laravel Uploader](https://pharaonic.dev/packages/laravel/uploader), which is installed with the package.

## Usage

```php
use Illuminate\Database\Eloquent\Model;
use Pharaonic\Laravel\Files\Concerns\HasFiles;
use Pharaonic\Laravel\Files\Contracts\HasFilesContract;
use Pharaonic\Laravel\Files\Definitions\File;

class Product extends Model implements HasFilesContract
{
    use HasFiles;

    protected $fillable = ['name', 'cover', 'gallery'];

    public function fileables(): array
    {
        return [
            File::make('cover')->images()->thumbnail(width: 400),
            File::make('gallery')->images()->multiple()->maxFiles(20),
        ];
    }
}

$product = Product::create([
    'name' => 'Laptop',
    'cover' => $request->file('cover'),
    'gallery' => $request->file('gallery'),
]);

$product->file('cover')->url;
$product->file('gallery')->active()->get();
$product->file('gallery')->add($request->file('photo'), position: 1);
```

## Documentation

Full documentation: [Laravel Has Files Documentation](https://pharaonic.dev/packages/laravel/has-files).

## Support & Security

See [SUPPORT.md](SUPPORT.md) and [SECURITY.md](SECURITY.md). Contributions are welcome; see [CONTRIBUTING.md](CONTRIBUTING.md).

## License

MIT. See [LICENSE](LICENSE).
