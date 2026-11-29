## Troubleshooting

### Files passed to create() are ignored

The fileable is not mass assignable. Add its name to `$fillable`, or set `$guarded = []`: with any other `$guarded`, Laravel fills only real columns. `forceFill()` assigns it anyway.

### Files assigned to a model are not saved

A `saving` listener of yours returns a value other than `null` or `false`. Laravel stops calling the remaining `saving` listeners as soon as one returns a value, so Has Files never sees the files and the save fails on an unknown column. Return nothing from `saving` listeners, or `false` to cancel.

### "The [cover] fileable holds one file"

A single fileable got a list, or a multiple fileable got one file. Give a multiple fileable a list (`[$file]`), or use its `add()` method.

### "conflicts with an attribute, cast, accessor, relation or method"

A fileable name is also a column, cast, accessor, relation or method of the model (`files` and `file` are taken by the concern). Rename the fileable, or the model member.

### A valid image is refused

The type comes from the content. Check `$request->file('cover')->getMimeType()`: an SVG, a HEIC photo or a renamed file is not one of the image types. Accept it with an untyped fileable and `accepts()`, or convert it before uploading.

### "Has Files needs both on one connection"

The owner model uses another connection than the files table. Set `connection` in `config/pharaonic/files.php` to the owners' connection, before migrating.

### ProcessingUnavailableException

A definition asks for video or audio processing and FFmpeg or FFprobe is not found, or the image driver cannot write the format. Install FFmpeg, or set `ffmpeg.binary` and `ffmpeg.ffprobe` in the Uploader's config; check GD or Imagick support for WebP and AVIF.

### Videos stay pending

No queue worker runs on the Uploader's processing queue. Start one with `php artisan queue:work`, then run `php artisan uploader:process --apply` to queue the pending uploads again.

### UploadInUseException when deleting an upload

A file still uses it. Remove the files that use it, through their handlers or by deleting their owners, then delete the upload.

### A gallery shows stale files

The model's `files` relation was loaded before another request changed the files. Reload it with `$product->load('files')`, or read the fileable from a fresh model.

### Files remain after deleting models

The models were deleted with a query (`Product::query()->delete()`), which runs no model code. Delete them one by one, or remove their files first.
