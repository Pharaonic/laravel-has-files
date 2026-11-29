## Multiple Files

A multiple fileable returns a `Pharaonic\Laravel\Files\Fileables\MultipleFiles`. Its files are always ordered, from position 1, and it is `Countable` and iterable.

### Reading

```php
$product->file('gallery')->get();    // Eloquent Collection of Models\File, by position
$product->file('gallery')->exists(); // true
$product->file('gallery')->count();  // 3
$product->file('gallery')->first();
$product->file('gallery')->last();
$product->file('gallery')->at(2);    // the file at position 2, or null

$product->file('gallery')->find($id);       // by attachment id, or null
$product->file('gallery')->findOrFail($id); // throws ModelNotFoundException
```

Ids are attachment ids (`$file->id`), never upload ids. `find()` only finds files of this fileable of this model, so an id from a request cannot reach another model's files.

### Views

These methods return a read-only view of the fileable. Views read a subset and never renumber positions; calling a write method on one throws a `LogicException`:

```php
$product->file('gallery')->active()->get();
$product->file('gallery')->inactive()->count();
$product->file('gallery')->reverse()->get();          // last position first
$product->file('media')->images()->active()->get();
$product->file('media')->videos()->first();
$product->file('media')->documents()->get();
```

`images()`, `videos()`, `audios()`, `documents()` and `archives()` filter by each file's detected type, on any multiple fileable. `at()` on a view returns the file at that stored position only when it matches the view.

### Adding and replacing

```php
$product->file('gallery')->add($photo);                 // at the end
$product->file('gallery')->add($photo, position: 2);    // the files from 2 move down
$product->file('gallery')->prepend($photo);             // at position 1
$product->file('gallery')->addMany($photos);            // at the end, in order
$product->file('gallery')->addMany($photos, position: 1);
$product->file('gallery')->set($photos);                // replaces every file
$product->file('gallery')->clear();                     // removes every file
```

`add()` and `prepend()` return the new `Models\File`; `addMany()` and `set()` return a collection. The whole batch is validated first, together with the files already attached, so a batch that would pass `maxFiles()` adds nothing. `set([])` clears the fileable.

### Ordering

```php
$product->file('gallery')->reorder([5, 3, 1, 2, 4]);

$image = $product->file('gallery')->findOrFail(3);
$image->moveTo(2);
$image->moveUp();
$image->moveDown();
$image->moveToFirst();
$image->moveToLast();
```

`reorder()` takes every attachment id of the fileable exactly once. A missing, repeated or foreign id throws an `InvalidArgumentException` and changes nothing. A position outside 1 to the number of files throws too; moving the first file up, or the last down, changes nothing. Removing a file moves the following files up, so positions stay 1, 2, 3… Disabled files keep their positions.

Ordering methods on the file of a single fileable throw a `LogicException`.

### Activation

```php
$product->file('gallery')->disable();                    // every file
$product->file('gallery')->enable();                     // every file, inactive ones included
$product->file('gallery')->findOrFail($id)->disable();   // one file
$product->file('gallery')->findOrFail($id)->toggle();
```

Activation is stored per attachment, so one upload can be active on one model and inactive on another. Disabling hides nothing by itself: filter with `active()` where you show files, and protect private files with the disk's visibility. New files are active.

### Concurrent requests

Every write locks the owner's row first, even when the fileable is empty, so two requests adding files to one product take turns: the order stays contiguous and `maxFiles()` holds. A unique index on owner, name and position backs the lock.
