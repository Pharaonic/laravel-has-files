## Examples

### 1. A product form with a cover and a gallery

The form request validates the input, and the model saves the files with the product.

- ===Model

  ```php title="app/Models/Product.php"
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
              File::make('cover')
                  ->images()
                  ->thumbnail(width: 400)
                  ->fallback('/images/no-cover.png'),

              File::make('gallery')
                  ->images()
                  ->multiple()
                  ->maxFiles(20)
                  ->resize(maxWidth: 1920)
                  ->convert('webp')
                  ->compress(80)
                  ->thumbnail(width: 400),
          ];
      }
  }
  ```

- ===Request

  ```php title="app/Http/Requests/StoreProductRequest.php"
  public function rules(): array
  {
      return [
          'name' => ['required', 'string', 'max:255'],
          'cover' => ['nullable', 'image', 'max:5120'],
          'gallery' => ['nullable', 'array', 'max:20'],
          'gallery.*' => ['image', 'max:5120'],
      ];
  }
  ```

- ===Controller

  ```php title="app/Http/Controllers/ProductController.php"
  public function store(StoreProductRequest $request)
  {
      $product = Product::create($request->validated());

      return redirect()->route('products.show', $product);
  }
  ```

### 2. A disk and a directory for each fileable

`disk()`, `path()` and `visibility()` choose where the new uploads of a fileable are stored. They apply to every file of that fileable; anything not set falls back to the Uploader's config, and `path()` is relative to the Uploader's base path.

```php title="app/Models/Product.php"
use Pharaonic\Laravel\Files\Definitions\File;

public function fileables(): array
{
    return [
        File::make('cover')
            ->images()
            ->disk('s3')
            ->path('products/covers')
            ->visibility('public'),

        File::make('invoices')
            ->documents()
            ->multiple()
            ->disk('local')
            ->path('invoices'),
    ];
}
```

The order of the calls does not matter: `images()` and `documents()` keep the settings made before them.

Definitions are read again on every call, so a path may depend on the model:

```php
File::make('invoices')
    ->documents()
    ->multiple()
    ->path('invoices/'.$this->getKey()),
```

A new model is inserted before its files are stored, so its key is already set.

A mixed fileable has one disk, path and visibility for all its types. Setting them inside a type's callback throws a `LogicException`.

:::warning Two classes named File
Fileables are declared with `Pharaonic\Laravel\Files\Definitions\File`. The attached rows are `Pharaonic\Laravel\Files\Models\File`. Alias one of them when a class uses both:

```php
use Pharaonic\Laravel\Files\Definitions\File;
use Pharaonic\Laravel\Files\Models\File as FileModel;
```
:::

To store one file somewhere else, upload it yourself and attach the `Upload`. It then counts as a reused upload: removing it from the fileable does not delete it.

```php
use Pharaonic\Laravel\Uploader\Facades\Uploader;

$upload = Uploader::upload($request->file('cover'), [
    'disk' => 's3',
    'path' => 'campaigns/2026',
]);

$product->file('cover')->set($upload);
```

### 3. Public and admin API resources

Expose only what each client needs. Never return the upload's disk, path or original name.

- ===Public

  ```php title="app/Http/Resources/ProductResource.php"
  public function toArray($request)
  {
      return [
          'id' => $this->id,
          'name' => $this->name,
          'cover' => $this->file('cover')->url,
          'gallery' => $this->file('gallery')
              ->active()
              ->get()
              ->map(fn ($image) => [
                  'url' => $image->url,
                  'thumbnail' => $image->thumbnail,
                  'alt' => $image->meta->alt ?? null,
              ]),
      ];
  }
  ```

- ===Admin

  ```php title="app/Http/Resources/Admin/ProductResource.php"
  public function toArray($request)
  {
      return [
          'id' => $this->id,
          'name' => $this->name,
          'gallery' => $this->file('gallery')
              ->get()
              ->map(fn ($image) => [
                  'id' => $image->id,
                  'position' => $image->position,
                  'is_active' => $image->is_active,
                  'url' => $image->url,
                  'meta' => $image->meta,
                  'size' => $image->size,
                  'status' => $image->upload->status ?? null,
              ]),
      ];
  }
  ```

Load the files once for a list:

```php
$products = Product::query()
    ->with('files')
    ->paginate();

return ProductResource::collection($products);
```

On S3, `url` is already a temporary URL for private files; call `$image->temporaryUrl(5)` for a shorter expiry.

### 4. Sorting and hiding gallery images

A drag-and-drop gallery sends the full order of attachment ids:

```php title="app/Http/Controllers/ProductGalleryController.php"
public function reorder(Request $request, Product $product)
{
    $request->validate([
        'order' => ['required', 'array'],
        'order.*' => ['integer'],
    ]);

    $product->file('gallery')->reorder($request->input('order'));

    return response()->noContent();
}

public function toggle(Product $product, int $file)
{
    $product->file('gallery')
        ->findOrFail($file)
        ->toggle();

    return back();
}
```

The primary image is the first active one:

```php
$primary = $product->file('gallery')
    ->active()
    ->first();
```

### 5. A media list with images, videos and PDFs

```php title="app/Models/Lesson.php"
public function fileables(): array
{
    return [
        File::make('media')
            ->multiple()
            ->maxFiles(15)
            ->mixed()
            ->images(fn (Image $images) => $images
                ->maxFiles(10)
                ->thumbnail())
            ->videos(fn (Video $videos) => $videos
                ->maxFiles(3)
                ->thumbnail(at: 2)
                ->compress(crf: 26))
            ->documents(fn (Document $documents) => $documents
                ->accepts('application/pdf')),
    ];
}
```

```blade title="resources/views/lessons/show.blade.php"
@foreach ($lesson->file('media')->active() as $item)
    @if ($item->type === 'image')
        <img src="{{ $item->url }}" alt="{{ $item->meta->alt ?? '' }}">
    @elseif ($item->type === 'video')
        <video src="{{ $item->url }}" poster="{{ $item->thumbnail }}" controls></video>
    @else
        <a href="{{ $item->url }}">{{ $item->meta->title ?? 'Download' }}</a>
    @endif
@endforeach
```

The videos play their original until the queue finishes processing them.

### 6. Picking an upload from a media library

```php title="app/Http/Controllers/ProductCoverController.php"
public function update(Request $request, Product $product)
{
    $upload = Upload::query()
        ->findOrFail($request->input('upload_id'));
    $this->authorize('use', $upload);

    $product->file('cover')->set($upload);
    $product->file('cover')->setMeta(['alt' => $request->input('alt')]);

    return back();
}
```

The library keeps its upload: removing the cover later never deletes it.
