## Configuration

The options live under `pharaonic.files`, published to `config/pharaonic/files.php`:

```php title="config/pharaonic/files.php"
return [
    'model' => \Pharaonic\Laravel\Files\Models\File::class,
    'table' => 'files',
    'connection' => null,
    'key_type' => 'integer',
    'detach_on_soft_delete' => false,
    'keep_replaced_uploads' => false,
];
```

| Option | Default | Description |
| --- | --- | --- |
| `model` | `Models\File` | The attachment model. A custom model must extend `Pharaonic\Laravel\Files\Models\File` |
| `table` | `files` | The table of the attachment rows |
| `connection` | `null` | The database connection; `null` is the application's default |
| `key_type` | `integer` | The `fileable_id` column type: `integer`, `uuid`, `ulid` or `string`, matching your owners' keys |
| `detach_on_soft_delete` | `false` | Detach the files on a soft delete too. By default a soft delete keeps them, so `restore()` brings them back |
| `keep_replaced_uploads` | `false` | Keep the upload of a replaced file, unlinked from the model. By default it is deleted; a fileable overrides this with `keepReplacedUploads()` |

`table`, `connection` and `key_type` are read when the migration runs. Changing them afterwards needs a migration of your own.

### Connections

Every write locks the owner row and runs in one transaction with it, so the files table must be on the owners' connection. Set `connection` when your owners use a connection other than the default. A write on a model whose connection differs is refused before anything is stored.

:::warning One owner key type per table
`fileable_id` has one type for every owner. On PostgreSQL, a `string` column cannot be compared with integer keys, so mix owner key types only on MySQL, MariaDB or SQLite. In a multi-tenant application with one database per tenant, keep the files table in the tenant's database, so identical owner ids never meet.
:::

### Storage and processing defaults

Has Files stores every file through [Laravel Uploader](https://pharaonic.dev/packages/laravel/uploader), so the storage and processing defaults are the Uploader's. To change them, publish the Uploader's config:

```bash
php artisan vendor:publish --tag=uploader-config
```

It is published to `config/pharaonic/uploader.php`. The options Has Files relies on:

| Option | Default | Used when |
| --- | --- | --- |
| `disk` | `FILESYSTEM_DISK` | A fileable does not call `disk()` |
| `path` | `/` | Always: a fileable's `path()` is a directory under it |
| `visibility` | `private` | A fileable does not call `visibility()` (non-local disks) |
| `expire` | `30` | `url` of private files on S3, and `temporaryUrl()` without minutes |
| `thumbnail` | width `400` | `thumbnail()` is called without a size, and the width of video thumbnails |
| `max_pixels` | `50000000` | Always: larger images and video frames are refused |
| `ffmpeg` | `ffmpeg`, `ffprobe` | Video and audio processing |
| `processing` | queued | Video and audio processing: queue, tries, timeout, or `sync` |

A fileable's own settings win over these defaults for its files only:

```php
File::make('cover')
    ->images()
    ->disk('s3')               // instead of the Uploader's disk
    ->path('products/covers')  // under the Uploader's path
    ->visibility('public'),    // instead of the Uploader's visibility
```

Nothing is processed unless the fileable asks for it, so the thumbnail, FFmpeg and processing options apply only to fileables that call processing methods (see [Processing](#processing)). No fileable setting bypasses `max_pixels`.

Has Files' own config, `config/pharaonic/files.php`, holds only the options above: the model, table, connection and key type.

### A custom model

Extend the model to add your own methods, then point `model` at it:

```php title="app/Models/Attachment.php"
namespace App\Models;

use Pharaonic\Laravel\Files\Models\File;

class Attachment extends File
{
    public function caption(): ?string
    {
        return $this->meta->caption ?? null;
    }
}
```

```php title="config/pharaonic/files.php"
'model' => \App\Models\Attachment::class,
```

Has Files ignores the global scopes of your model in its own queries, the `files()` relation and the handlers included, so positions, limits and deletes always count every row. Filter in your own queries, or use the handlers' `active()`.

Handlers, the `files()` relation and the events then use `App\Models\Attachment`.
