# Changelog

All notable changes to this project will be documented in this file.

## 13.0.0 - Unreleased

`13.x` supports Laravel 13 on PHP 8.3, 8.4 and 8.5.

### Compatibility

- Laravel 13.0+ on PHP 8.3, 8.4 or 8.5.
- Requires `pharaonic/laravel-uploader` `^13.3.1`.
- The same API, configuration, migration, behavior and Laravel Boost resources as 12.0.0.

## 12.0.0 - Unreleased

`12.x` supports Laravel 12 on PHP 8.2, 8.3, 8.4 and 8.5.

### Compatibility

- Laravel 12.0+ on PHP 8.2, 8.3, 8.4 or 8.5.
- Requires `pharaonic/laravel-uploader` `^12.2.1`.
- The same API, configuration, migration, behavior and Laravel Boost resources as 11.0.0.

## 11.0.0 - Unreleased

`11.x` supports Laravel 11 on PHP 8.2, 8.3 and 8.4.

### Compatibility

- Laravel 11.0+ on PHP 8.2, 8.3 or 8.4.
- Requires `pharaonic/laravel-uploader` `^11.2.1`.
- The same API, configuration, migration, behavior and Laravel Boost resources as 10.0.0.

## 10.0.0 - Unreleased

`10.x` supports Laravel 10 on PHP 8.1, 8.2 and 8.3.

### Added

- Laravel Boost resources: a guideline in `resources/boost/guidelines/core.blade.php` and the `has-files-development` skill, so `php artisan boost:install` teaches a coding agent the package. Documented in the new AI Ready section.

### Compatibility

- Laravel 10.0+ on PHP 8.1, 8.2 or 8.3.
- Requires `pharaonic/laravel-uploader` `^10.2.1`.
- The same API, configuration, migration and behavior as 9.0.0.

## 9.0.0 - Unreleased

`9.x` supports Laravel 9 on PHP 8.0, 8.1 and 8.2.

### Compatibility

- Laravel 9.33+ on PHP 8.0, 8.1 or 8.2. Laravel Uploader 9.x needs Laravel 9.33, the first 9.x release that requires a Carbon release working on PHP 8.2.
- Requires `pharaonic/laravel-uploader` `^9.1.1`.
- The same API, configuration, migration and behavior as 8.0.0.

## 8.0.0 - Unreleased

`8.x` supports Laravel 8 on PHP 8.0 and 8.1.

### Compatibility

- Laravel 8.75+ on PHP 8.0 or 8.1.
- Requires `pharaonic/laravel-uploader` `^8.1.1`.
- The same API, configuration, migration and behavior as 7.0.0.

## 7.0.0 - Unreleased

`7.x` supports Laravel 7 on PHP 8.0.

### Compatibility

- Laravel 7.30+ on PHP 8.0.
- Requires `pharaonic/laravel-uploader` `^7.1.1`.
- The same API, configuration, migration and behavior as 6.0.0.
- The test suite runs on Pest.

## 6.0.0 - Unreleased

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

### Changed

- Breaking: the 3.x API (`Traits\HasFiles`, `Traits\FilesHandler`, the `$filesOptions` property, the observers and the `field`, `model_type` and `model_id` columns) is replaced. Fileables are no longer added to `$fillable` automatically, and are read with `$model->file('name')`.
- Breaking: removing or replacing a file no longer deletes an upload the package did not create.
- The package requires Laravel Uploader `^6.2.1` and only the `illuminate/*` components it uses, instead of `laravel/framework` and Laravel Assistant.
