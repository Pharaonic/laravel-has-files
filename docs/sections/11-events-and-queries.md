## Events and Queries

### Events

Has Files dispatches these events after the transaction of the change commits. A change that rolls back dispatches nothing.

| Event | Dispatched | Properties |
| --- | --- | --- |
| `Events\FileAttached` | Once per file added by `set()`, `add()`, `addMany()`, `prepend()` or a save | `$owner`, `$file` |
| `Events\FileDetached` | Once per file removed, replaced, cleared, or detached by a hard delete | `$owner`, `$file` |
| `Events\FileActivated` | Once per file whose activation changed to active | `$owner`, `$file` |
| `Events\FileDeactivated` | Once per file whose activation changed to inactive | `$owner`, `$file` |
| `Events\FilesReordered` | Once per `reorder()` or move that changed the order | `$owner`, `$name` |

No event is dispatched for a change that does nothing, such as disabling an inactive file. The namespace is `Pharaonic\Laravel\Files\Events`. Processing events, `UploadProcessed` and `UploadProcessingFailed`, belong to the Uploader.

```php title="app/Providers/EventServiceProvider.php"
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Pharaonic\Laravel\Files\Events\FileAttached;

Event::listen(FileAttached::class, function (FileAttached $event) {
    Log::info('File attached', ['fileable' => $event->file->name, 'file' => $event->file->id]);
});
```

### Turning events off

Set `events` to `false` to dispatch none of them:

```php title="config/pharaonic/files.php"
'events' => false,
```

To silence them for one piece of work, run it inside `withoutFileEvents()`, a static method every `HasFiles` model has:

```php
Product::withoutFileEvents(function () use ($product, $images) {
    $product->file('gallery')->set($images);   // no FileAttached or FileDetached
});
```

- It covers every model's Has Files events, not only the class you call it on, and leaves Eloquent's own model events alone.
- The choice is made when the change is made: a change inside the callback stays silent even when your transaction commits after the callback returned.
- Calls nest, and events come back when the callback returns or throws. It returns the callback's result.

### The files relation

`files()` is a `morphMany` relation to every attached file of the model, of every fileable. It always loads each file's upload and the upload's thumbnail with it, so eager loading `files` is enough when you list models:

```php
$products = Product::with('files')->get();   // files, uploads and thumbnails: three queries

foreach ($products as $product) {
    echo $product->file('cover')->url;                  // no query
    echo $product->file('gallery')->active()->count();  // no query
}
```

Fileables read the loaded relation instead of querying. A write through Has Files unloads the relation, so the next read sees the change.

### Query scopes

```php
Product::whereHasFile('cover')->get();               // products with a cover
Product::whereHasFile('gallery', true)->get();       // with an active gallery file
Product::whereDoesntHaveFile('cover')->get();        // products without one
```

The scopes are subqueries on the files table, which shares the owners' connection.

### JSON and API resources

Handlers are never added to `toArray()` or `toJson()`. The `files` relation appears there only when you load it, without its `upload` (which carries the disk and path). Choose what you expose in an API resource; see [Examples](#examples).
