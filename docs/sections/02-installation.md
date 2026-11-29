## Installation

Install the package with Composer. Laravel discovers the service provider, and the migrations run with your own.

### Requirements

- PHP 8.2, 8.3, 8.4 or 8.5
- Laravel 12.0 or newer within 12.x
- `pharaonic/laravel-uploader` 12.2.1 or newer within 12.x (installed automatically)
- The GD or Imagick extension, only for thumbnails and image processing
- FFmpeg and FFprobe, only for video and audio processing, with a queue worker unless processing is synchronous

### Composer Installation

```bash title="Terminal" no-line-numbers
composer require pharaonic/laravel-has-files
```

### Run Migrations

The package loads its migrations automatically. `migrate` creates the Uploader's `uploads` table and the `files` table:

```bash title="Terminal" no-line-numbers
php artisan migrate
```

Set the [`table`, `connection` and `key_type` options](#configuration) before you run it: the migration reads them. To copy the migrations into `database/migrations` instead, publish them:

```bash title="Terminal" no-line-numbers
php artisan vendor:publish --tag=files-migrations
```

### Publish Configuration

Publish the configuration file to `config/pharaonic/files.php` when you need to change a default:

```bash title="Terminal" no-line-numbers
php artisan vendor:publish --tag=files-config
```

The validation messages (English and Arabic) publish with `--tag=files-translations`. The `pharaonic` and `laravel-has-files` tags publish everything.

:::success Installation Complete
You're all set! Add the HasFiles concern to a model and declare its first fileable in [Basic Usage](#basic-usage).
:::
