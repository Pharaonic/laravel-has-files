## Single Files

A single fileable returns a `Pharaonic\Laravel\Files\Fileables\SingleFile`. Writes need a saved model; to give a file to a new model, assign it and call `save()`.

```php
$file = $product->file('cover')->set($request->file('cover')); // replaces the current file

$product->file('cover')->get();       // Models\File, or null
$product->file('cover')->exists();    // true
$product->file('cover')->isActive();  // true

$product->file('cover')->disable();
$product->file('cover')->enable();
$product->file('cover')->toggle();
$product->file('cover')->setMeta(['alt' => 'Front view']);
$product->file('cover')->remove();
```

`enable()`, `disable()` and `toggle()` return the handler, so calls chain. `toggle()` does not return the new state; read it afterwards:

```php
$active = $product->file('cover')->toggle()->isActive();
```

### Read-only properties

The handler reads its file's properties. They are `null` when there is no file, except `url`, which falls back to the fileable's `fallback()`:

```php
$product->file('cover')->url;        // "https://example.com/file/Xk2…jpg"
$product->file('cover')->thumbnail;  // the thumbnail URL, or null
$product->file('cover')->meta;       // stdClass, or null
$product->file('cover')->size;       // 48213
$product->file('cover')->mime;       // "image/jpeg"
$product->file('cover')->extension;  // "jpg"
$product->file('cover')->type;       // "image"
$product->file('cover')->is_active;  // true
$product->file('cover')->id;         // the attachment id
```

Any other property throws an `InvalidArgumentException`. Each read loads the file, so read it once when you need several values:

```php
$cover = $product->file('cover')->get();

echo $cover?->url;
echo $cover?->thumbnail;
```

### When the fileable is empty

| Call | Result |
| --- | --- |
| `get()` | `null` |
| `exists()`, `isActive()` | `false` |
| `enable()`, `disable()`, `toggle()`, `remove()` | Nothing happens |
| `setMeta()` | Throws `ModelNotFoundException` |
| `url` | The fallback, or `null` |
| `temporaryUrl()` | `null` |

### Fallbacks

`fallback()` gives a single fileable a URL to show when it is empty. It is a presentation value only: `exists()` stays `false`.

```php title="app/Models/User.php"
File::make('avatar')->images()->fallback(fn (User $user) => 'https://ui-avatars.com/api/?name='.urlencode($user->name)),
```

### Temporary URLs

`url` already returns a temporary URL for private files on S3. Ask for one with your own expiry:

```php
$product->file('manual')->temporaryUrl(10); // valid for 10 minutes
```

The disk must support temporary URLs; the Uploader throws a `RuntimeException` otherwise.
