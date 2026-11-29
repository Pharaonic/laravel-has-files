# Maintaining This Package

This file records package-specific maintainer facts that are safe to keep in the public repository.

## Purpose

Attach files to Eloquent models through declared fileables: single or ordered multiple, typed (image, video, audio, document, archive, mixed), with activation, metadata and processing delegated to Laravel Uploader. It replaces Has Images.

## Supported Laravel lines

One branch per Laravel major, from `6.x` to the newest major. Each line's PHP range, `illuminate/*` constraint, and tools follow the Pharaonic Laravel line table. `6.x` runs PHPUnit, because Pest cannot install on Laravel 6; later lines run Pest.

Releases 1.x–3.x supported Laravel 6+ and 10+. The `N.x` lines replace them; 3.x receives no further releases. 6.0.0 is a redesign with no upgrade path from 3.x or Has Images: no 3.x table, data or API is carried over.

From `10.x` the package ships Laravel Boost resources (`resources/boost/`: the guideline and the `has-files-development` skill), with `BoostResourcesTest`, the README `AI Ready` badge and the docs `ai-ready` section. They describe only public API, are the same on every line from `10.x`, and a change to them is ported like a fix. The lines below `10.x` have none, because Boost needs Laravel 10.

## Core library

None. Storage, URLs, thumbnails and processing belong to `pharaonic/laravel-uploader`, required at the same line. Has Files passes its `Processing\Image`, `Video` or `Audio` options only when a definition asks for processing, and never touches the filesystem itself.

## Public API invariants

Configuration keys (`pharaonic.files.*`), publish tags, and translation keys are public API.

- `Concerns\HasFiles` (`fileables()`, `files()`, `file()`, the `whereHasFile` and `whereDoesntHaveFile` scopes) and `Contracts\HasFilesContract`.
- `Definitions\File::make()` and the typed definitions `Image`, `Video`, `Audio`, `Document`, `Archive` and `MixedFile` with their fluent methods. `Mixed` is a reserved word in PHP 8, so the mixed definition is `MixedFile`.
- `Fileables\SingleFile` and `Fileables\MultipleFiles` and their methods and read-only properties.
- `Models\File`, its table columns, its `upload` and `fileable` relations, its accessors and its methods.
- The events `FileAttached`, `FileDetached`, `FileActivated`, `FileDeactivated` and `FilesReordered`, and `Exceptions\UploadInUseException`.
- The migration file `2021_02_01_000003_create_pharaonic_files_table.php` keeps its name; schema changes come as new migrations. On `6.x`–`8.x` its class is named (`CreatePharaonicFilesTable`, prefixed so it never clashes with an application's own `CreateFilesTable`), since anonymous migrations start at Laravel 8.37.
- Publish tags: `pharaonic`, `laravel-has-files`, `pharaonic-config`, `files-config`, `pharaonic-migrations`, `files-migrations`, `pharaonic-translations`, `files-translations`.
- `Actions\*` (`AttachFiles`, `DetachFiles`, `OrderFiles`, `ActivateFiles`, `SaveFiles`, one `handle()` each, as in the Uploader) and `Support\*` are `@internal`. Definition methods marked `@internal` (`name()`, `isMultiple()`, `check()`, `definitionFor()`, `uploadOptions()`, `assertValid()`…) are not public API either.

## Package-specific constraints

- Every write runs in a transaction on the files connection and locks the owner row first (`lockForUpdate`), so writes to one owner never interleave, even on an empty fileable. The files connection must be the owner's; another connection is refused before anything is written. The unique `(fileable_type, fileable_id, name, position)` index backs the lock, and positions move in two steps (shift past the highest, then set) so the index never breaks mid-update.
- Laravel's after-commit support exists only from 8.19, so `Support\Transactions` keeps its own callbacks through `TransactionCommitted` and `TransactionRolledBack`, as the Uploader does. Events and owned-upload deletion run after commit.
- `HasFiles` overrides no `Model` method (owner decision, 2026-11-29). `Observers\FilesObserver` does the work: `saving` moves assigned values out of the attributes into a `WeakMap` and checks them before the row is written, `saved` stores them, `deleted` detaches them, `replicating` drops them. Fileables are read with `file('name')` only, and mass assignment needs them in `$fillable` (or `$guarded = []`).
- The model write and the file writes are not one transaction: validation runs before the row is written, but a storage failure leaves the row. Callers needing both atomically wrap the save in `DB::transaction()`.
- `detach_on_soft_delete` (default `false`) and `keep_replaced_uploads` (default `false`, overridden per fileable by `keepReplacedUploads()`) are public config keys.
- The `upload_id` foreign key (restrict) is created only when the files and uploads tables share a connection; `Observers\UploadInUseObserver` (`deleting` on `Upload`) refuses to delete an upload in use on every connection. It and the owned-upload clean-up count files through `Support\UploadUsage`, which ignores the file model's global scopes. On separate connections, `Attachments::write()` wraps the files transaction in one on the uploads connection, so the lock on a reused upload holds until the files commit.
- Has Files queries ignore the file model's global scopes (`withoutGlobalScopes()` in `Attachments::query()`, `files()` and `UploadUsage`), so positions, limits and deletes see every row.
- `Support\Transactions` also listens to `TransactionBeginning`: Laravel lowers the level without an event when a commit fails, so entries above the level a new transaction begins at are discarded as rolled back. The Uploader's own `Transactions` does the same from 6.2.1, which is why the requirement is `^6.2.1`.
- The test suite runs on SQLite by default. `FILES_DB=mysql|mariadb|pgsql` with `FILES_DB_HOST`, `_PORT`, `_DATABASE`, `_USERNAME` and `_PASSWORD` runs it on a server, migrating afresh per test. The lock tests run on servers only. CI runs the suite on MySQL 8.4, MariaDB 11 and PostgreSQL 16 with FFmpeg in the `databases` job of `build.yml`, a package-specific addition to the template workflow; keep it when syncing the workflow from the template.
- Media tests generate their fixtures with FFmpeg and are skipped without it; the missing-binary test always runs.

## Branch notes

Fixes land on the oldest affected line and are ported to every later line and `develop`.

## Documentation

https://pharaonic.dev/packages/laravel/has-files

Keep this file factual and package-specific. General Pharaonic engineering policy belongs in the private engineering repository, not here.
