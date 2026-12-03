# Changelog

All notable changes to this project are documented here.

## 13.1.0 - 2026-12-03

### Added

- The `events` option (default `true`) and `Model::withoutFileEvents(callable)`, which silences Has Files events for every model while the callback runs. A change made inside stays silent when its transaction commits later; scopes nest and end even when the callback throws.
- The `cleanup_on_soft_delete` (default `false`) and `cleanup_on_force_delete` (default `true`) options. With `cleanup_on_force_delete` off, a permanent delete keeps the model's file rows.
- An upgrade guide, including the migrations that copy a 3.x `files` table.
- A test runs `php artisan boost:install` with `laravel/boost` (a development dependency) and checks that it installs the guideline and the skill.

### Changed

- The traits behind the definitions and handlers moved to `Concerns`: `CanCheckFiles`, `HasCardinalitySettings`, `HasLifecycleSettings`, `HasStorageSettings`, `HasValidationSettings` and `Filterable`.
- The config file lists `connection` first. No key changed.
- The "refers to an upload that does not exist" error of an upload deleted while it was being attached uses the translated `files::validation.missing_upload` message.
- Every PHP file declares strict types, and the service provider's `register()` and `boot()` declare `void`.
- The package requires `illuminate/container` and `composer-runtime-api`, which it uses directly, and no longer `illuminate/console`, which it never used.
- The 6.0.0 entry lists the 3.x removals under Removed and the requirements under Compatibility.
- Laravel Boost resources: the skill lists the `events` and clean-up options, `withoutFileEvents()`, the configuration in its new order and the fluent `toggle()`.
- The AI Ready docs say which Boost installs what (Boost 2.2.3 or later installs the guideline and the skill) and that `boost:install` adds the package once it is selected.
- CI runs in stages behind a final `quality` gate, including the MySQL, MariaDB and PostgreSQL jobs and a Composer archive check, with third-party actions pinned to commits.

### Deprecated

- `detach_on_soft_delete`: use `cleanup_on_soft_delete`. The old key is still read.
- The 13.0 trait names `Definitions\Concerns\ChecksFiles`, `ConfiguresCardinality`, `ConfiguresLifecycle`, `ConfiguresStorage`, `ConfiguresValidation` and `Fileables\Concerns\FiltersFiles`, kept as aliases of the new traits.

### Fixed

- `files-translations` publishes to `lang_path('vendor/files')`. It used to publish to `resources/lang/vendor/files`, which created `resources/lang` and made Laravel read every translation from there, so the application's own `lang` directory (created by `php artisan lang:publish`) stopped loading.

## 13.0.0 - 2026-11-29

`13.x` supports Laravel 13 on PHP 8.3, 8.4 and 8.5.

### Compatibility

- Laravel 13.0+ on PHP 8.3, 8.4 or 8.5.
- Requires `pharaonic/laravel-uploader` `^13.3.1`.
- The same API, configuration, migration, behavior and Laravel Boost resources as 12.0.0.

## 12.0.0 - 2026-11-29

`12.x` supports Laravel 12 on PHP 8.2, 8.3, 8.4 and 8.5.

### Compatibility

- Laravel 12.0+ on PHP 8.2, 8.3, 8.4 or 8.5.
- Requires `pharaonic/laravel-uploader` `^12.2.1`.
- The same API, configuration, migration, behavior and Laravel Boost resources as 11.0.0.

## 11.0.0 - 2026-11-29

`11.x` supports Laravel 11 on PHP 8.2, 8.3 and 8.4.

### Compatibility

- Laravel 11.0+ on PHP 8.2, 8.3 or 8.4.
- Requires `pharaonic/laravel-uploader` `^11.2.1`.
- The same API, configuration, migration, behavior and Laravel Boost resources as 10.0.0.

## 10.0.0 - 2026-11-29

`10.x` supports Laravel 10 on PHP 8.1, 8.2 and 8.3.

### Added

- Laravel Boost resources: a guideline in `resources/boost/guidelines/core.blade.php` and the `has-files-development` skill, so `php artisan boost:install` teaches a coding agent the package. Documented in the new AI Ready section.

### Compatibility

- Laravel 10.0+ on PHP 8.1, 8.2 or 8.3.
- Requires `pharaonic/laravel-uploader` `^10.2.1`.
- The same API, configuration, migration and behavior as 9.0.0.

## 9.0.0 - 2026-11-29

`9.x` supports Laravel 9 on PHP 8.0, 8.1 and 8.2.

### Compatibility

- Laravel 9.33+ on PHP 8.0, 8.1 or 8.2. Laravel Uploader 9.x needs Laravel 9.33, the first 9.x release that requires a Carbon release working on PHP 8.2.
- Requires `pharaonic/laravel-uploader` `^9.1.1`.
- The same API, configuration, migration and behavior as 8.0.0.

## 8.0.0 - 2026-11-29

`8.x` supports Laravel 8 on PHP 8.0 and 8.1.

### Compatibility

- Laravel 8.75+ on PHP 8.0 or 8.1.
- Requires `pharaonic/laravel-uploader` `^8.1.1`.
- The same API, configuration, migration and behavior as 7.0.0.

## 7.0.0 - 2026-11-29

`7.x` supports Laravel 7 on PHP 8.0.

### Compatibility

- Laravel 7.30+ on PHP 8.0.
- Requires `pharaonic/laravel-uploader` `^7.1.1`.
- The same API, configuration, migration and behavior as 6.0.0.
- The test suite runs on Pest.

## 6.0.0 - 2026-11-29

The first release of the per-Laravel-major lines and a redesign of the package. `6.x` supports Laravel 6 on PHP 8.0. Has Images is absorbed: images are a type of file.

### Added

- Fileables declared with `fileables()` and `Definitions\File::make()`: single by default, `multiple()` for an ordered list. Typed definitions from `images()`, `videos()`, `audios()`, `documents()`, `archives()` and `mixed()`, each with only its own settings.
- Shared settings: `maxSize()`, `maxFiles()`, `accepts()`, `rules()`, `validateUsing()`, `authorizeReuse()`, `disk()`, `path()`, `visibility()`, `allowDuplicates()`, `fallback()`, `keepUploads()`, `keepReplacedUploads()`, `appendOnUpdate()` and `replaceOnUpdate()`. File types are checked from the file content.
- Processing through Laravel Uploader 6.2, only when asked: `resize()`, `compress()`, `convert()`, `thumbnail()`, `withoutThumbnail()` and `preserveOriginal()` on images; FFmpeg processing on videos and audio.
- The `SingleFile` and `MultipleFiles` handlers returned by `$model->file('name')`, with activation, metadata, one-based positions, moves, `reorder()`, read-only views and type filters.
- Files assigned through `create()`, `update()`, `fill()` or attributes are checked before the model is written and saved with it, through a model observer: no model method is overridden. A hard delete detaches the files; a soft delete keeps them unless `detach_on_soft_delete` is on.
- The `is_active`, `position`, `meta` and `owns_upload` columns. Uploads the package created are deleted after the last file using them is removed; reused uploads are never deleted, and an upload in use cannot be deleted (`Exceptions\UploadInUseException`).
- The `FileAttached`, `FileDetached`, `FileActivated`, `FileDeactivated` and `FilesReordered` events, dispatched after commit.
- The `whereHasFile()` and `whereDoesntHaveFile()` scopes.
- The `model`, `table`, `connection`, `key_type`, `detach_on_soft_delete` and `keep_replaced_uploads` config options under `pharaonic.files`, published with the `files-config` tag.
- English and Arabic validation messages, feature and unit test suites, PHPStan, Laravel Pint, GitHub community files, Dependabot and a CI matrix.

### Removed

- The 3.x API: `Traits\HasFiles`, `Traits\FilesHandler`, the `$files` and `$filesOptions` properties, the observers, and the `field`, `model_type` and `model_id` columns. Fileables are no longer added to `$fillable` automatically, and are read with `$model->file('name')`.
- Deleting an upload the package did not create when its file is removed or replaced.

### Compatibility

- The package requires Laravel Uploader `^6.2.1` and only the `illuminate/*` components it uses, instead of `laravel/framework` and Laravel Assistant.
- There is no automatic upgrade from 3.x or Has Images; the upgrade guide describes the manual steps.
