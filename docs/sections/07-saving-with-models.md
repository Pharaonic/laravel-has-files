## Saving With Models

Fileables behave like attributes on assignment. When the model saves, Has Files takes the value out of the attributes on `saving`, checks the files before the row is written, and stores them on `saved`, right after the model's own insert or update.

```php
$product = Product::create(['name' => 'Laptop', 'cover' => $image, 'gallery' => $images]);

$product->update(['cover' => $newImage, 'gallery' => $newImages]);

$product->cover = $anotherImage;
$product->gallery = $anotherBatch;
$product->save();
```

### What each value does

| Value | Single fileable | Multiple fileable |
| --- | --- | --- |
| Key left out | Unchanged | Unchanged |
| One file | Replaces the file | Refused |
| A list of files | Refused | Replaces the files (or adds them with `appendOnUpdate()`) |
| `null` | Removes the file | Removes every file |
| `[]` | Refused | Removes every file, also with `appendOnUpdate()` |

A refused value throws an `InvalidArgumentException` on `save()`, before the model row is written. The files themselves are validated at the same point, and again while they are stored, including the files the fileable already has.

### Rules that stay Eloquent's

- **Mass assignment.** `create()`, `update()` and `fill()` respect `$fillable` and `$guarded`: list the fileables in `$fillable`, or set `$guarded = []`. Any other `$guarded` lets Laravel fill real columns only, so the files are dropped. `forceFill()` assigns them anyway.
- **Saving without changes.** A model whose only change is a file still saves: `$product->save()` returns `true`, writes the file and leaves the row and its `updated_at` untouched.
- **Reading.** `$product->file('cover')` shows what is saved. A file you assigned appears only after `save()`.
- **Cancelled saves.** When a `saving` listener returns `false`, nothing is written and the assigned files stay, ready for the next `save()`. A `saving` listener must return nothing or `false`: any other value stops Laravel from calling the listeners after it, Has Files included.
- **Failures.** When a file fails validation, the save stops before the model row is written and the assigned values stay, so you can fix the input and call `save()` once more. A failure while storing comes after the model is written: the files stored so far are deleted, but the model row stays. Wrap the save in `DB::transaction()` when the model and its files must succeed or fail together.
- **Serialization.** Until the model saves, an assigned file sits in its attributes like any other value, so `toArray()`, `toJson()` and a clone see it. `replicate()` drops it, and after `save()` it is gone from the attributes.

`firstOrCreate()` and `updateOrCreate()` work with fileables in the values, never in the lookup attributes:

```php
Product::firstOrCreate(['name' => 'Laptop'], ['cover' => $image]);
Product::updateOrCreate(['name' => 'Laptop'], ['gallery' => $images]);
```

### Deleting models

A permanent delete, `forceDelete()` or `delete()` on a model without `SoftDeletes`, detaches every file of the model right after the row is deleted, including files of fileables you no longer declare. A soft delete keeps them, and `restore()` brings the model back with its files. Two options change this:

```php title="config/pharaonic/files.php"
'cleanup_on_soft_delete' => true,    // detach the files on a soft delete too
'cleanup_on_force_delete' => false,  // keep the file rows after a permanent delete
```

A file detached by a soft delete does not come back with `restore()`. The uploads Has Files created are deleted after the commit, once no other file uses them. With `cleanup_on_force_delete` off, the rows of a deleted model stay in the files table, and their uploads with them, until you remove them yourself.

`cleanup_on_soft_delete` replaces `detach_on_soft_delete`, which still works but is deprecated: a published config with `'detach_on_soft_delete' => true` keeps detaching on a soft delete.

### Replacing files

Replacing a file, by assigning a new one, `update()`, or a handler's `set()`, detaches the old file and deletes the upload Has Files created for it. To keep that upload, unlinked from the model, set `keep_replaced_uploads` to `true`, or call `keepReplacedUploads()` on a fileable; the fileable's choice wins over the config:

```php
File::make('contract')->documents()->keepReplacedUploads();
File::make('avatar')->images()->keepReplacedUploads(false);
```

Removing a file with `remove()`, `clear()` or `null` still deletes its upload; use `keepUploads()` to keep every upload of a fileable.

`replicate()` copies neither the files nor the assigned values.

### Transactions

File writes run in a transaction on the files connection, nested in yours when you open one. The model's own insert or update is not part of that transaction unless you open one around it. Events and upload deletions wait for the outermost commit; when your transaction rolls back, the files stored inside it are deleted and no event is dispatched.

```php
DB::transaction(function () use ($product, $request) {
    $product->update(['name' => $request->input('name')]);
    $product->file('gallery')->addMany($request->file('photos'));
});
```

:::warning What bypasses the lifecycle
Query builder writes run no model code: `Product::query()->delete()`, `update()`, `insert()`, `upsert()` and `MassPrunable` leave the files as they are. Delete models one by one, or detach their files first.
:::

Uploads stored on a database connection other than the files connection are deleted when the files transaction rolls back, but the two connections never share one atomic transaction.
