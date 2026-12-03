## Upgrade Guide

### From 12.0 to 12.1

12.1 adds options and moves internal traits; code written for 12.0 keeps working.

- **New options:** `events`, `cleanup_on_soft_delete` and `cleanup_on_force_delete`, see [Configuration](#configuration). A published `config/pharaonic/files.php` from 12.0 keeps working without them: the defaults match 12.0's behavior.
- **Renamed option:** `detach_on_soft_delete` is now `cleanup_on_soft_delete`. The old key is still read, so rename it in your published config when convenient.
- **Translations:** `files-translations` now publishes to `lang/vendor/files`. If you published them on 12.0, move `resources/lang/vendor/files` to `lang/vendor/files` and delete `resources/lang` when nothing else is in it: while that folder exists, Laravel reads every translation from it instead of `lang`.
- **Events:** `Model::withoutFileEvents()` silences Has Files events for one piece of work; see [Events and Queries](#events-and-queries).
- **Traits:** the traits behind the definitions and handlers moved to `Pharaonic\Laravel\Files\Concerns`. The 12.0 names below still resolve to them; update any reference you made to them.

| 12.0 | 12.1 |
| --- | --- |
| `Definitions\Concerns\ChecksFiles` | `Concerns\CanCheckFiles` |
| `Definitions\Concerns\ConfiguresCardinality` | `Concerns\HasCardinalitySettings` |
| `Definitions\Concerns\ConfiguresLifecycle` | `Concerns\HasLifecycleSettings` |
| `Definitions\Concerns\ConfiguresStorage` | `Concerns\HasStorageSettings` |
| `Definitions\Concerns\ConfiguresValidation` | `Concerns\HasValidationSettings` |
| `Fileables\Concerns\FiltersFiles` | `Concerns\Filterable` |

### Between Laravel lines

Every Laravel major has its own line (`6.x` for Laravel 6 … `13.x` for Laravel 13) with the same package code. When you upgrade Laravel, require the line of the new major, for example on Laravel 13:

```bash title="Terminal" no-line-numbers
composer require pharaonic/laravel-has-files:^13.0
```

No migration or code change is needed between lines.

### From 3.x, 2.x or Has Images

6.0.0 was a redesign, and every later line shares it. Nothing of the 3.x API is kept, and the 3.x table is not converted for you. Plan the upgrade as a breaking one. The steps below copy the 3.x `files` table; Has Images kept its rows in a table of its own, which they do not cover.

#### What changed

| 3.x (2.x) | 12.x |
| --- | --- |
| `Pharaonic\Laravel\Files\Traits\HasFiles` (2.x: `Pharaonic\Laravel\Files\HasFiles`) | `Pharaonic\Laravel\Files\Concerns\HasFiles` and `Contracts\HasFilesContract` |
| `protected $files = ['cover', …]` with options (2.x: `$filesAttributes` and `$filesOptions`) | `fileables()` returning `Definitions\File::make('cover')…` |
| Fileables added to `$fillable` automatically | Add them to `$fillable` yourself |
| `$model->cover` returns the file | `$model->file('cover')` returns a handler; `->get()` the file |
| One file per field | One file, or an ordered list with `multiple()` |
| Columns `field`, `model_type`, `model_id` | `name`, `fileable_type`, `fileable_id`, plus `position`, `is_active`, `owns_upload`, `meta` |
| Removing a file deletes its upload | Only uploads Has Files created are deleted; uploads you attached stay |
| `laravel/framework`, Laravel Uploader 4, Laravel Assistant | The `illuminate/*` components and Laravel Uploader at the same line |
| Has Images (`pharaonic/laravel-has-images`) | An `images()` fileable |

#### 1. Upgrade the Uploader

Has Files 12.x needs Laravel Uploader at the same line. Follow its upgrade guide first, so the `uploads` table matches it.

#### 2. Move the 3.x table aside

The 12.x migration has a new file name, so `migrate` would try to create `files` while the 3.x table still has that name. Rename it with a migration whose name sorts before the package's `2021_02_01_000003_create_pharaonic_files_table`:

```php title="database/migrations/2021_02_01_000002_rename_has_files_3x_table.php"
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

class RenameHasFiles3xTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('files') && Schema::hasColumn('files', 'model_type')) {
            Schema::rename('files', 'files_v3');
        }
    }
}
```

Set `key_type` before you migrate: 3.x stored every owner key as a string, while 12.x uses `integer` unless you choose `uuid`, `ulid` or `string`.

#### 3. Copy the rows

Add a second migration that copies each 3.x row into the new table. 3.x deleted an upload with its file, so the copied rows own their uploads:

```php title="database/migrations/2026_12_02_000000_copy_has_files_3x_rows.php"
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CopyHasFiles3xRows extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('files_v3')) {
            return;
        }

        $positions = [];

        DB::table('files_v3')->orderBy('id')->each(function ($row) use (&$positions) {
            $key = $row->model_type.'|'.$row->model_id.'|'.$row->field;
            $positions[$key] = ($positions[$key] ?? 0) + 1;

            DB::table('files')->insert([
                'fileable_type' => $row->model_type,
                'fileable_id' => $row->model_id,
                'upload_id' => $row->upload_id,
                'name' => $row->field,
                'position' => $positions[$key],
                'is_active' => true,
                'owns_upload' => true,
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
            ]);
        });

        Schema::drop('files_v3');
    }
}
```

Then run `php artisan migrate`. Field names longer than 100 characters, the 12.x limit for `name`, need shortening first.

#### 4. Update the models

Declare each 3.x field as a fileable with the same name, so the copied rows belong to it, and add it to `$fillable`. A 3.x field that held one file becomes a single fileable; declare `multiple()` only where you now want a list:

```php title="app/Models/Product.php"
use Illuminate\Database\Eloquent\Model;
use Pharaonic\Laravel\Files\Concerns\HasFiles;
use Pharaonic\Laravel\Files\Contracts\HasFilesContract;
use Pharaonic\Laravel\Files\Definitions\File;

class Product extends Model implements HasFilesContract
{
    use HasFiles;

    protected $fillable = ['name', 'cover'];

    public function fileables(): array
    {
        return [
            File::make('cover')->images(),
        ];
    }
}
```

Replace `$product->cover` reads with `$product->file('cover')->url` (or `->get()` for the file), and review code that relied on uploads being deleted with their files.
