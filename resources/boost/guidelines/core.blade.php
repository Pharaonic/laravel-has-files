## Has Files (pharaonic/laravel-has-files)

Attaches files to Eloquent models through declared fileables: one file or an ordered list, typed as images, videos, audio, documents, archives or a mixed list. Every file is a `pharaonic/laravel-uploader` `Upload`, which owns storage, URLs, thumbnails and processing. Use the `has-files-development` skill for the full API (installed by Boost 2; Boost 1 installs this guideline only).

### Conventions

- Models use `Pharaonic\Laravel\Files\Concerns\HasFiles`, implement `Contracts\HasFilesContract`, and declare files in `fileables()` with `Definitions\File::make('name')`. Never add a column for a fileable.
- Mass-assigned fileables must be in `$fillable` (or `$guarded = []`); otherwise `create()` and `update()` drop them silently.
- Read files with `$model->file('name')` only: it returns a `SingleFile` or `MultipleFiles` handler, even when empty. `$model->name` is not a reader.
- Give fileables an `UploadedFile` or an existing `Upload` model. Paths, URLs, ids and hashes are refused.
- Processing is opt-in: `images()` only restricts the accepted types. Call `thumbnail()`, `resize()`, `convert()` or `compress()` to process.
- Eager load `files` when listing models (`Product::with('files')`); handlers read the loaded relation without queries.
- Validation failures throw Laravel's `ValidationException`, keyed `cover` or `gallery.2`, so form requests and APIs handle them as usual.
- Query builder deletes and updates run no model code: delete owners one by one, or their files stay.

### Main features

@verbatim
<code-snippet name="Declare fileables and save files with the model" lang="php">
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
            File::make('cover')->images()->thumbnail(),
            File::make('gallery')->images()->multiple()->maxFiles(20)->convert('webp'),
        ];
    }
}

$product = Product::create([
    'name' => $request->input('name'),
    'cover' => $request->file('cover'),
    'gallery' => $request->file('gallery', []),
]);

$product->file('cover')->url;
$product->file('gallery')->active()->get(); // Collection of Models\File, by position
</code-snippet>
@endverbatim

@verbatim
<code-snippet name="Manage an ordered list" lang="php">
$product->file('gallery')->add($request->file('photo'), position: 2);
$product->file('gallery')->reorder([5, 3, 1, 2, 4]);   // every attachment id, once
$product->file('gallery')->findOrFail($id)->disable(); // attachment id, never an upload id
$product->file('cover')->remove();
</code-snippet>
@endverbatim
