<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Pharaonic\Laravel\Files\FilesServiceProvider;
use Pharaonic\Laravel\Files\Tests\TestCase;

class ServiceProviderTest extends TestCase
{
    public function test_the_config_is_merged(): void
    {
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
    }

    public function test_resources_are_published_under_the_pharaonic_tags(): void
    {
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
    }

    public function test_the_migration_creates_the_table(): void
    {
        $this->assertTrue(Schema::hasColumns('files', [
            'id', 'fileable_type', 'fileable_id', 'upload_id', 'name', 'position', 'is_active', 'owns_upload', 'meta', 'created_at', 'updated_at',
        ]));
    }

    public function test_the_migrations_roll_back(): void
    {
        if ($this->engine() !== 'sqlite') {
            $this->markTestSkipped('Rolled back on SQLite only, to leave the server schema to migrate:fresh.');
        }

        Artisan::call('migrate:rollback', ['--path' => realpath(__DIR__.'/../../database/migrations'), '--realpath' => true]);

        $this->assertFalse(Schema::hasTable('files'));
    }

    public function test_the_translations_are_registered(): void
    {
        $this->assertSame('The cover is invalid.', __('files::validation.invalid', ['attribute' => 'cover']));
        $this->assertSame('الغلاف غير صالح.', __('files::validation.invalid', ['attribute' => 'الغلاف'], 'ar'));
    }
}
