## Definitions

`File::make()` returns an untyped definition. Pick a type to restrict the accepted files and unlock that type's processing:

```php title="app/Models/Product.php"
public function fileables(): array
{
    return [
        File::make('cover')->images(),
        File::make('intro')->videos(),
        File::make('podcasts')->audios()->multiple(),
        File::make('manual')->documents()->accepts('application/pdf'),
        File::make('archives')->archives()->multiple(),
        File::make('attachments')->multiple(),
    ];
}
```

| Selector | Accepts | Returns |
| --- | --- | --- |
| `images()` | JPEG, PNG, GIF, WebP, BMP and AVIF | `Definitions\Image` |
| `videos()` | Any `video/*` type | `Definitions\Video` |
| `audios()` | Any `audio/*` type | `Definitions\Audio` |
| `documents()` | PDF, Word, Excel, PowerPoint, OpenDocument, RTF, plain text and CSV | `Definitions\Document` |
| `archives()` | ZIP, 7z, RAR, tar, gzip, bzip2 and xz | `Definitions\Archive` |
| `mixed()` | The types you list | `Definitions\MixedFile` |
| none | Any type | `Definitions\File` |

A type is selected once: `Image` has no `videos()` method, and video settings do not exist on images. The type lists do not overlap, so every file belongs to one type at most.

:::warning SVG is not an image type
SVG files can carry scripts, so `images()` does not accept them. To store SVG logos, use an untyped fileable with `accepts('image/svg+xml')` and serve them through the Uploader's file route, which downloads SVG instead of rendering it.
:::

### Shared settings

Every definition has these settings, in any order, before or after the type:

| Method | Description |
| --- | --- |
| `multiple()` / `single()` | Hold an ordered list of files, or one file (the default) |
| `maxSize(int $bytes)` | The largest file accepted |
| `maxFiles(int $count)` | The most files a multiple fileable holds, active or not |
| `accepts(string ...$mimes)` | Accept only these MIME types: `application/pdf` or `image/*` |
| `rules(array\|string $rules)` | Laravel validation rules for new uploaded files |
| `validateUsing(Closure $callback)` | A check receiving the file (UploadedFile or Upload) and the model; return `false` or throw to reject it |
| `authorizeReuse(Closure $callback)` | Decide whether an existing Upload may be attached; receives the Upload and the model |
| `disk(string)`, `path(string)`, `visibility(string)` | Where new uploads are stored (`public` or `private`) |
| `allowDuplicates()` | Allow the same Upload twice in this fileable |
| `fallback(string\|Closure $url)` | The URL a single fileable shows when empty |
| `keepUploads()` | Never delete the uploads this fileable created |
| `keepReplacedUploads(bool $keep = true)` | Keep the upload of a replaced file, unlinked from the model; without a call, the `keep_replaced_uploads` config decides |
| `appendOnUpdate()` / `replaceOnUpdate()` | What a list given to `update()` does (replace by default) |

```php
File::make('gallery')->images()->multiple()->maxFiles(20)->maxSize(5 * 1024 * 1024)
    ->disk('s3')->path('products')->visibility('public');
```

### How limits combine

Limits only add up, they never loosen each other:

1. The Uploader's own limits, such as `max_pixels`, always apply.
2. The type accepts its own MIME list, and the fileable's `accepts()` narrows it.
3. In a mixed fileable, each type's `accepts()` narrows it again, and both the fileable's and the type's `maxSize()` must pass.

`accepts()` on a typed definition must stay inside that type: `File::make('manual')->images()->accepts('application/pdf')` is refused.

### Mixed fileables

`mixed()` lists the accepted types explicitly. Each type takes an optional callback, which receives that type's definition for its own limits and processing:

```php title="app/Models/Product.php"
use Pharaonic\Laravel\Files\Definitions\Document;
use Pharaonic\Laravel\Files\Definitions\Image;
use Pharaonic\Laravel\Files\Definitions\Video;

File::make('media')->multiple()->maxFiles(15)->mixed()
    ->images(fn (Image $images) => $images->maxFiles(10)->compress(80))
    ->videos(fn (Video $videos) => $videos->maxFiles(3)->compress(crf: 23))
    ->documents(fn (Document $documents) => $documents->accepts('application/pdf')),
```

All files of a mixed fileable share one order. A file whose type is not listed is refused. A callback sets limits, accepted types, rules and processing; settings of the whole fileable, such as `multiple()`, `disk()` or `fallback()`, throw a `LogicException` there. A mixed fileable with no type is invalid.

### Invalid definitions

Definitions are checked the first time the model reads or sets an attribute, and again on every write. Invalid names, conflicting names, `maxFiles()` without `multiple()`, an `accepts()` outside the type, and conflicting processing settings (such as `compress()` with `bitrate()` on a video) throw an `InvalidArgumentException` naming the fileable.

`fileables()` runs again for every write, so settings may depend on the model or the config. The names are read once per model instance and must not depend on its attributes.
