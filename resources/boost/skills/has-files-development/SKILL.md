---
name: has-files-development
description: Attaching files to Eloquent models with pharaonic/laravel-has-files (the HasFiles concern, fileables() definitions, typed images, videos, audio, documents, archives and mixed fileables, SingleFile and MultipleFiles handlers, ordering, activation, metadata, opt-in processing through Laravel Uploader, validation, reused uploads, events and query scopes). Use when adding a cover, gallery, video or attachments to a model, saving uploaded files with a model, ordering or hiding files, listing models with their files, or testing that code.
---

# Has Files Development

## When to use this skill

Use this skill when a model needs files (an avatar, a product cover, an ordered gallery, an intro video, PDF attachments, a media list), when you save uploaded files from a request with a model, read or link them in views and API resources, add, order, enable, disable or remove files, attach an upload picked from a media library, react to file events, or write tests for that code.

## Setup

The package is auto-discovered and requires `pharaonic/laravel-uploader`, which stores the files. Run the migrations; publish the config only to change a default, before migrating:

```bash
php artisan vendor:publish --tag=files-config        # config/pharaonic/files.php
php artisan vendor:publish --tag=files-translations  # validation messages (en, ar)
php artisan migrate
```

```php
'connection' => null,               // must be the owners' connection
'model' => \Pharaonic\Laravel\Files\Models\File::class, // a custom model must extend it
'table' => 'files',
'key_type' => 'integer',            // integer, uuid, ulid or string (up to 255 characters, compared by the column's collation)
'events' => true,                   // false turns every Has Files event off
'cleanup_on_soft_delete' => false,  // a soft delete keeps the files by default
'cleanup_on_force_delete' => true,  // a permanent delete detaches the files by default
'keep_replaced_uploads' => false,   // a replaced file's upload is deleted by default
```

`detach_on_soft_delete`, the old name of `cleanup_on_soft_delete`, is deprecated and still read. `table`, `connection` and `key_type` are read when the migration runs. Storage defaults (disk, path, visibility, thumbnail size, FFmpeg, queue) are the Uploader's, in `config/pharaonic/uploader.php`.

## Declaring fileables

```php
use Illuminate\Database\Eloquent\Model;
use Pharaonic\Laravel\Files\Concerns\HasFiles;
use Pharaonic\Laravel\Files\Contracts\HasFilesContract;
use Pharaonic\Laravel\Files\Definitions\Document;
use Pharaonic\Laravel\Files\Definitions\File;
use Pharaonic\Laravel\Files\Definitions\Image;
use Pharaonic\Laravel\Files\Definitions\Video;

class Product extends Model implements HasFilesContract
{
    use HasFiles;

    protected $fillable = ['name', 'cover', 'gallery', 'intro', 'manual', 'media'];

    public function fileables(): array
    {
        return [
            File::make('cover')->images()->thumbnail(width: 400),
            File::make('gallery')->images()->multiple()->maxFiles(20)->maxSize(5 * 1024 * 1024)
                ->resize(maxWidth: 1920)->convert('webp')->compress(80),
            File::make('intro')->videos()->thumbnail(at: 3)->compress(crf: 23),
            File::make('manual')->documents()->accepts('application/pdf')->disk('s3')->visibility('private'),
            File::make('media')->multiple()->maxFiles(15)->mixed()
                ->images(fn (Image $images) => $images->maxFiles(10))
                ->videos(fn (Video $videos) => $videos->maxFiles(3))
                ->documents(fn (Document $documents) => $documents->accepts('application/pdf')),
        ];
    }
}
```

- A fileable holds one file unless `multiple()`. Names start with a letter, use letters, digits and underscores, and cannot be a column, cast, accessor, relation or method of the model (`file` and `files` are taken).
- Type selectors, once per definition: `images()` (JPEG, PNG, GIF, WebP, BMP, AVIF; never SVG), `videos()`, `audios()`, `documents()`, `archives()`, `mixed()`, or none for any type. Types are detected from the file content.
- Shared settings: `multiple()`, `single()`, `maxSize(int $bytes)`, `maxFiles(int $count)` (multiple only), `accepts(string ...$mimes)` (inside the type), `rules(array|string)`, `validateUsing(Closure)` (receives the file and the model; return `false` or throw to reject), `authorizeReuse(Closure)` (receives the `Upload` and the model), `disk()`, `path()`, `visibility('public'|'private')`, `allowDuplicates()`, `fallback(string|Closure $url)` (single only), `keepUploads()`, `keepReplacedUploads(bool $keep = true)`, `appendOnUpdate()`, `replaceOnUpdate()`.
- Image processing: `thumbnail(?int $width = null, ?int $height = null, bool $ratio = true)`, `withoutThumbnail()`, `resize(?int $maxWidth, ?int $maxHeight, bool $upscale = false)`, `compress(int $quality)`, `convert('jpg'|'png'|'gif'|'webp'|'avif')`, `preserveOriginal()`.
- Video processing (FFmpeg, queued): `thumbnail(?float $at, ?int $width)`, `resize()`, `compress(int $crf)` or `bitrate(int $kilobits)`, `codec('h264'|'h265'|'vp9'|'av1')`, `convert('mp4'|'mov'|'mkv'|'webm')`, `frameRate()`, `mute()`, `preserveOriginal()`, `synchronous()`.
- Audio processing (FFmpeg, queued): `convert('mp3'|'aac'|'m4a'|'ogg'|'opus'|'wav'|'flac')`, `bitrate()`, `sampleRate()`, `channels()`, `preserveOriginal()`, `synchronous()`.
- Nothing is processed unless a processing method is called. An invalid definition throws `InvalidArgumentException` naming the fileable.

## Saving with the model

```php
$product = Product::create(['name' => 'Laptop', 'cover' => $request->file('cover'), 'gallery' => $request->file('gallery', [])]);
$product->update(['cover' => $request->file('cover')]);
$product->gallery = [$photo1, $photo2];
$product->save();
```

| Value | Single fileable | Multiple fileable |
| --- | --- | --- |
| Key left out | Unchanged | Unchanged |
| One file | Replaces it | Refused |
| A list | Refused | Replaces them (adds with `appendOnUpdate()`) |
| `null` | Removes it | Removes all |
| `[]` | Refused | Removes all |

Files are validated before the row is written and stored right after it. A storage failure after the row is written leaves the row: wrap the save in `DB::transaction()` when both must succeed together. A permanent delete detaches every file unless `cleanup_on_force_delete` is `false`; a soft delete keeps them unless `cleanup_on_soft_delete` is `true`. `replicate()` copies no files.

## Reading files

```php
$cover = $product->file('cover');     // SingleFile
$cover->get();                        // ?Models\File
$cover->exists(); $cover->isActive();
$cover->url;                          // or the fallback when empty
$cover->thumbnail; $cover->meta; $cover->size; $cover->mime; $cover->extension; $cover->type; $cover->id;
$cover->temporaryUrl(10);             // minutes; the disk must support temporary URLs

$gallery = $product->file('gallery'); // MultipleFiles, Countable and iterable, ordered from position 1
$gallery->get(); $gallery->count(); $gallery->first(); $gallery->last(); $gallery->at(2);
$gallery->find($id); $gallery->findOrFail($id);   // attachment ids, scoped to this model's fileable
$gallery->active()->get(); $gallery->inactive()->count(); $gallery->reverse()->get();
$product->file('media')->images()->get();         // views by type: images, videos, audios, documents, archives
```

Views are read-only: a write on one throws `LogicException`. Each handler property read loads the file, so call `get()` once when you need several values.

## Changing files

Handlers write at once and need a saved model:

```php
$product->file('cover')->set($file);                  // returns Models\File
$product->file('cover')->setMeta(['alt' => 'Front']); // throws ModelNotFoundException when empty
$product->file('cover')->enable(); // disable(), toggle(), remove(); toggle() returns the handler: read the state with ->isActive()

$product->file('gallery')->add($file);                // at the end; add($file, position: 2), prepend($file)
$product->file('gallery')->addMany($files);           // returns a Collection
$product->file('gallery')->set($files);               // replaces every file; set([]) clears
$product->file('gallery')->clear();
$product->file('gallery')->reorder([5, 3, 1, 2, 4]);  // every attachment id exactly once
$product->file('gallery')->disable();                 // every file

$image = $product->file('gallery')->findOrFail($id);
$image->moveTo(2); $image->moveUp(); $image->moveDown(); $image->moveToFirst(); $image->moveToLast();
$image->disable(); $image->setMeta(['caption' => 'Side']); $image->remove();
```

A batch is validated as a whole with the files already attached, so a batch past `maxFiles()` adds nothing. Removing a file moves the following ones up. Disabling hides nothing by itself: filter with `active()` where you show files.

## Reusing uploads

```php
use Pharaonic\Laravel\Uploader\Models\Upload;

$upload = Upload::query()->findOrFail($request->input('upload_id'));
$this->authorize('use', $upload); // looking it up and authorizing it is your job

$product->file('gallery')->add($upload);
```

A reused upload is checked like a new file but never reprocessed or moved, and never deleted by Has Files. Uploads Has Files created are deleted after the commit once no file uses them, unless `keepUploads()`. Deleting an upload still in use throws `Exceptions\UploadInUseException`.

## Events and queries

Events in `Pharaonic\Laravel\Files\Events`, dispatched after commit: `FileAttached`, `FileDetached`, `FileActivated`, `FileDeactivated` (`$owner`, `$file`) and `FilesReordered` (`$owner`, `$name`). Processing results are the Uploader's `UploadProcessed` and `UploadProcessingFailed`.

Turn them off with the `events` option, or for one piece of work with `Model::withoutFileEvents(fn () => ...)`: it returns the callback's result, covers every model, nests, and keeps a change made inside silent when its transaction commits later. Eloquent's own model events still fire.

```php
$products = Product::with('files')->get();       // files, uploads and thumbnails in three queries
Product::whereHasFile('cover')->get();
Product::whereHasFile('gallery', true)->get();    // with an active file
Product::whereDoesntHaveFile('cover')->get();
```

Handlers are never in `toArray()`; choose what to expose in an API resource.

## Pitfalls

- A fileable missing from `$fillable` is dropped by `create()` and `update()` without an error.
- `$model->cover` is not a reader; use `$model->file('cover')`. A file you assigned appears only after `save()`.
- A `saving` listener returning anything but `null` or `false` stops the listeners after it, Has Files included.
- Ids are attachment ids (`$file->id`), never upload ids.
- Query builder writes (`Product::query()->delete()`, `update()`, `MassPrunable`) leave the files.
- The files table must be on the owners' connection; a model on another connection is refused.
- Video and audio processing without FFmpeg throws `ProcessingUnavailableException` before anything is stored; processed files stay `pending` until a queue worker runs.
- `synchronous()` processing holds the owner row lock until FFmpeg finishes; keep media on the queue.

## Testing

```php
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Pharaonic\Laravel\Files\Events\FileAttached;

test('the product is saved with its cover', function () {
    Storage::fake('local'); // the Uploader's disk, or the fileable's disk()
    Event::fake([FileAttached::class]);

    $product = Product::create(['name' => 'Laptop', 'cover' => UploadedFile::fake()->image('cover.jpg', 800, 600)]);

    expect($product->file('cover')->exists())->toBeTrue();
    Storage::disk('local')->assertExists($product->file('cover')->get()->upload->path);
    Event::assertDispatched(FileAttached::class);
});

test('a PDF is not an image', function () {
    Product::create(['name' => 'Laptop', 'cover' => UploadedFile::fake()->create('cover.pdf', 10, 'application/pdf')]);
})->throws(ValidationException::class);
```

- `UploadedFile::fake()->image()` needs GD. On fake files, `getMimeType()` returns the MIME type you pass to `create()`, or the one of the name, so a fake passes the type check without real content. Use a real file to test that a renamed file is refused.
- Events and upload deletions run when the outermost transaction commits. `RefreshDatabase` on in-memory SQLite opens no transaction, so they run at once; on MySQL or PostgreSQL it wraps each test in a transaction that never commits, and so does `DatabaseTransactions`. Use `DatabaseMigrations` (or in-memory SQLite) for those tests.
- Set `config(['pharaonic.uploader.processing.sync' => true])` to run media processing inside the test, with FFmpeg installed.
