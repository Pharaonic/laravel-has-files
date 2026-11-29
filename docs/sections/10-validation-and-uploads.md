## Validation and Uploads

### Validation errors

A file that fails a fileable's checks throws Laravel's `Illuminate\Validation\ValidationException`, so a form request redirects back with the errors and an API returns 422. The keys are the fileable name, with the file's index for multiple fileables:

```php
// ['cover' => ['The cover must be a file of an accepted type.']]
// ['gallery.2' => ['The gallery.2 may not be greater than 2048 kilobytes.']]
// ['gallery' => ['The gallery may not have more than 20 files.']]
// ['media' => ['The media may not have more than 3 video files.']]
```

The messages ship in English (`en`) and Arabic (`ar`) and follow the application locale. Publish them with `php artisan vendor:publish --tag=files-translations` to change them or add another language; they live under `files::validation`.

The type is detected from the file's content, never from its name or the browser's MIME type: a PHP script named `photo.jpg` is refused by `images()`. Keep validating requests in your form requests too. Has Files checks what it stores; it does not replace your input validation.

### Reusing uploads

Attach an `Upload` you already stored, for example one picked in a media library:

```php
use Pharaonic\Laravel\Uploader\Models\Upload;

$upload = Upload::query()->findOrFail($request->input('upload_id'));
$this->authorize('use', $upload);

$product->file('gallery')->add($upload);
```

The upload is checked like a new file (type, size and limits, from its stored MIME type and size), but it is attached as it is: it is never reprocessed or moved. Looking it up and authorizing it are your job; add a check every time it is attached with `authorizeReuse()`:

```php title="app/Models/Product.php"
File::make('gallery')->images()->multiple()
    ->authorizeReuse(fn (Upload $upload, Product $product) => $upload->created_at->isAfter(now()->subDay())),
```

A fileable refuses the same upload twice unless you call `allowDuplicates()`.

### Who deletes the uploads

| Upload | When its last file is removed |
| --- | --- |
| Created by Has Files from an UploadedFile | Deleted after the commit, unless the fileable has `keepUploads()` |
| Created by Has Files, and its file was replaced | Deleted too, unless `keepReplacedUploads()` or the `keep_replaced_uploads` config keeps it |
| An existing Upload you attached | Kept |

The deletion checks every file of every model first: an upload attached somewhere else stays. While a file uses an upload, deleting the upload throws `Pharaonic\Laravel\Files\Exceptions\UploadInUseException`, and the database refuses it too when the files and uploads tables share a connection. Remove the files first, then delete the upload. The check counts every file row, also rows a global scope of your custom file model hides.

When the uploads table is on another connection than the files table, there is no foreign key, so Has Files opens a transaction on the uploads connection around each write: a reused upload stays locked until its file is committed, and a removal that comes at the same moment waits for it.

Giving a fileable the upload it already holds, as in `$product->update(['cover' => $product->file('cover')->get()->upload])`, keeps the upload owned, so it is still deleted once it is really replaced.

### Private files

Store a fileable on a private disk, or with `visibility('private')` on S3, and `url` returns the Uploader's URL for it: a temporary URL on S3, or the hashed file route on local disks. Disabling a file does not protect its URL. Check access in your controller before you hand out a URL, and use `temporaryUrl()` with a short expiry for sensitive files.
