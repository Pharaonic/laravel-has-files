## Basic Usage

### Declare fileables

Use the `HasFiles` concern, implement `HasFilesContract`, and return your fileables from `fileables()`. A fileable holds one file unless you call `multiple()`:

```php title="app/Models/Product.php"
use Illuminate\Database\Eloquent\Model;
use Pharaonic\Laravel\Files\Concerns\HasFiles;
use Pharaonic\Laravel\Files\Contracts\HasFilesContract;
use Pharaonic\Laravel\Files\Definitions\File;

class Product extends Model implements HasFilesContract
{
    use HasFiles;

    protected $fillable = ['name', 'cover', 'gallery', 'attachments'];

    public function fileables(): array
    {
        return [
            File::make('cover')->images(),
            File::make('gallery')->images()->multiple()->maxFiles(20),
            File::make('attachments')->multiple(),
        ];
    }
}
```

`HasFiles` overrides none of your model's methods: it saves and detaches files through model events. List the fileables you mass assign in `$fillable`, or set `$guarded = []`. With any other `$guarded`, Laravel only fills real columns, so the files are dropped.

Names start with a letter and contain letters, digits and underscores. A name cannot be one of the model's attributes, casts, accessors, relations or methods (`files` and `file` included), and each name is declared once.

### Save files with the model

Assign files like attributes. They are checked before the model is written and saved right after it:

```php title="app/Http/Controllers/ProductController.php"
$product = Product::create([
    'name' => $request->input('name'),
    'cover' => $request->file('cover'),
    'gallery' => $request->file('gallery', []),
]);

$product->update(['cover' => $request->file('cover')]);
```

A single fileable takes one file, and a multiple fileable takes a list. `null` empties either. See [Saving With Models](#saving-with-models) for every case.

### Read files

`file()` always returns the fileable's handler, even when it is empty:

```php
$product->file('cover')->url;        // the file URL, or the fallback
$product->file('cover')->exists();   // true
$product->file('cover')->get();      // Pharaonic\Laravel\Files\Models\File, or null

$product->file('gallery')->get();    // Eloquent Collection, ordered by position
$product->file('gallery')->count();  // 3
$product->file('gallery')->first()?->url;

foreach ($product->file('gallery') as $image) {
    echo $image->url;
}
```

### Change files directly

Handlers write at once, on a saved model:

```php
$product->file('gallery')->add($request->file('photo'));
$product->file('gallery')->findOrFail($id)->disable();
$product->file('cover')->remove();
```

:::info What files can you give?
An `Illuminate\Http\UploadedFile`, such as `$request->file('cover')`, or an `Upload` model you already stored. Paths, URLs, ids and hashes are refused, so a request can never point Has Files at a file on your server.
:::
