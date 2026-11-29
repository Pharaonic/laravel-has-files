## API Reference

### HasFiles concern

`Pharaonic\Laravel\Files\Concerns\HasFiles`, used with `Pharaonic\Laravel\Files\Contracts\HasFilesContract`.

| Method | Description | Returns |
| --- | --- | --- |
| `fileables()` | Your fileable definitions (empty by default) | `array` |
| `file(string $name)` | The handler of a fileable | `SingleFile\|MultipleFiles` |
| `files()` | Every attached file of the model | `MorphMany` |
| `whereHasFile(string $name, bool $activeOnly = false)` | Scope: models with a file in the fileable | `Builder` |
| `whereDoesntHaveFile(string $name)` | Scope: models without one | `Builder` |

Assigning `$model->{name}` keeps the value in the attributes until `save()`, where it is taken out before the row is written. The concern overrides no model method: it registers an observer on `saving`, `saved`, `deleted` and `replicating`, so it works next to any other trait.

### Definitions

`Definitions\File::make(string $name)` returns a `File`. The type selectors on `File` are `images()`, `videos()`, `audios()`, `documents()`, `archives()` and `mixed()`. The shared settings are listed in [Definitions](#definitions), and the processing methods of `Image`, `Video` and `Audio` in [Processing](#processing). `MixedFile` adds `images()`, `videos()`, `audios()`, `documents()` and `archives()`, each taking an optional callback.

### SingleFile

| Method | Description | Returns |
| --- | --- | --- |
| `set(UploadedFile\|Upload $input)` | Attach a file, replacing the current one | `Models\File` |
| `get()` | The file | `?Models\File` |
| `exists()` | Whether there is a file | `bool` |
| `isActive()` | Whether there is an active file | `bool` |
| `enable()`, `disable()`, `toggle()` | Change the activation; nothing happens when empty | `SingleFile` |
| `setMeta(?array $meta)` | Replace the metadata; throws when empty | `SingleFile` |
| `remove()` | Detach the file | `SingleFile` |
| `temporaryUrl(?int $minutes = null)` | A temporary URL | `?string` |
| `name()` | The fileable name | `string` |

Properties: `id`, `url`, `thumbnail`, `meta`, `size`, `mime`, `extension`, `type`, `is_active`.

### MultipleFiles

| Method | Description | Returns |
| --- | --- | --- |
| `add(UploadedFile\|Upload $input, ?int $position = null)` | Add a file at the end or at a position | `Models\File` |
| `addMany(array $inputs, ?int $position = null)` | Add files in order | `Collection` |
| `prepend(UploadedFile\|Upload $input)` | Add a file at position 1 | `Models\File` |
| `set(array $inputs)` | Replace every file | `Collection` |
| `clear()` | Remove every file | `MultipleFiles` |
| `enable()`, `disable()` | Change the activation of every file | `MultipleFiles` |
| `reorder(array $ids)` | Order by a list of every attachment id | `MultipleFiles` |
| `get()` | The files, by position | `Collection` |
| `exists()`, `count()` | Whether there are files, how many | `bool`, `int` |
| `first()`, `last()`, `at(int $position)` | One file | `?Models\File` |
| `find(int\|string $id)`, `findOrFail(int\|string $id)` | A file by attachment id | `?Models\File`, `Models\File` |
| `active()`, `inactive()`, `reverse()` | Read-only views | `MultipleFiles` |
| `images()`, `videos()`, `audios()`, `documents()`, `archives()` | Read-only views of one type | `MultipleFiles` |
| `name()` | The fileable name | `string` |

### Models\File

| Column | Description |
| --- | --- |
| `id` | The attachment id |
| `fileable_type`, `fileable_id` | The owner, with your morph map |
| `upload_id` | The Uploader upload |
| `name` | The fileable name |
| `position` | From 1; always 1 in a single fileable |
| `is_active` | `true` by default |
| `owns_upload` | Whether Has Files created the upload |
| `meta` | A JSON object or `null`, read as `stdClass` |
| `created_at`, `updated_at` | Timestamps |

| Accessor or relation | Description |
| --- | --- |
| `url`, `thumbnail` | URLs from the upload, `null` without one |
| `mime`, `size`, `extension` | From the upload |
| `type` | `image`, `video`, `audio`, `document`, `archive` or `null` |
| `upload` | The `Upload` (hidden from JSON) |
| `fileable` | The owner model (hidden from JSON) |

| Method | Description | Returns |
| --- | --- | --- |
| `isActive()` | The activation | `bool` |
| `enable()`, `disable()`, `toggle()` | Change the activation | `static` |
| `setMeta(?array $meta)` | Replace the metadata: `[]` stores `{}`, `null` removes it, a list is refused | `static` |
| `remove()` | Detach the file; the following ones move up | `void` |
| `moveTo(int $position)`, `moveUp()`, `moveDown()`, `moveToFirst()`, `moveToLast()` | Move a file of a multiple fileable | `static` |
| `temporaryUrl(?int $minutes = null)` | A temporary URL | `?string` |

### Exceptions

| Exception | Thrown when |
| --- | --- |
| `Illuminate\Validation\ValidationException` | A file fails the fileable's type, size, count, duplicate, rule or authorization checks |
| `InvalidArgumentException` | An invalid definition, an unknown fileable, a value of the wrong shape, an invalid position or order |
| `LogicException` | A write on an unsaved model or a view, ordering a single fileable, or a connection other than the owner's |
| `Illuminate\Database\Eloquent\ModelNotFoundException` | `findOrFail()` finds nothing, `setMeta()` on an empty single fileable, or moving a file removed since it was read |
| `Exceptions\UploadInUseException` | Deleting an upload a file still uses |
