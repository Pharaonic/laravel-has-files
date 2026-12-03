<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Pharaonic\Laravel\Files\FilesServiceProvider;

test('the config is merged', function () {
    $this->assertSame([
        'connection' => null,
        'model' => \Pharaonic\Laravel\Files\Models\File::class,
        'table' => 'files',
        'key_type' => 'integer',
        'events' => true,
        'cleanup_on_soft_delete' => false,
        'cleanup_on_force_delete' => true,
        'keep_replaced_uploads' => false,
    ], config('pharaonic.files'));
});

test('resources are published under the pharaonic tags', function () {
    foreach (['pharaonic', 'laravel-has-files'] as $tag) {
        $this->assertCount(3, ServiceProvider::pathsToPublish(FilesServiceProvider::class, $tag));
    }

    foreach (['config', 'migrations', 'translations'] as $kind) {
        $this->assertCount(1, ServiceProvider::pathsToPublish(FilesServiceProvider::class, 'files-'.$kind));
        $this->assertNotEmpty(ServiceProvider::pathsToPublish(FilesServiceProvider::class, 'pharaonic-'.$kind));
    }

    $this->assertContains(
        $this->app->configPath('pharaonic/files.php'),
        ServiceProvider::pathsToPublish(FilesServiceProvider::class, 'files-config')
    );
    $this->assertContains(
        lang_path('vendor/files'),
        ServiceProvider::pathsToPublish(FilesServiceProvider::class, 'files-translations'),
        'Translations publish to the application language path, where Laravel 9 looks for vendor overrides.'
    );
});

test('the migration creates the table', function () {
    $this->assertTrue(Schema::hasColumns('files', [
        'id', 'fileable_type', 'fileable_id', 'upload_id', 'name', 'position', 'is_active', 'owns_upload', 'meta', 'created_at', 'updated_at',
    ]));
});

test('the migrations roll back', function () {
    if ($this->engine() !== 'sqlite') {
        $this->markTestSkipped('Rolled back on SQLite only, to leave the server schema to migrate:fresh.');
    }

    Artisan::call('migrate:rollback', ['--path' => realpath(__DIR__.'/../../database/migrations'), '--realpath' => true]);

    $this->assertFalse(Schema::hasTable('files'));
});

test('the translations are registered', function () {
    $this->assertSame('The cover is invalid.', __('files::validation.invalid', ['attribute' => 'cover']));
    $this->assertSame('الغلاف غير صالح.', __('files::validation.invalid', ['attribute' => 'الغلاف'], 'ar'));
});
