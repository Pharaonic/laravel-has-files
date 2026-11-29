<?php

namespace Pharaonic\Laravel\Files;

use Composer\InstalledVersions;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Database\Events\TransactionCommitted;
use Illuminate\Database\Events\TransactionRolledBack;
use Illuminate\Foundation\Console\AboutCommand;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Pharaonic\Laravel\Files\Observers\UploadInUseObserver;
use Pharaonic\Laravel\Files\Support\Resolve;
use Pharaonic\Laravel\Files\Support\Transactions;
use Pharaonic\Laravel\Uploader\Models\Upload;

class FilesServiceProvider extends ServiceProvider
{
    /**
     * @return void
     */
    public function register()
    {
        $this->mergeConfigFrom(__DIR__.'/../config/files.php', 'pharaonic.files');

        $this->app->singleton(Transactions::class);
    }

    /**
     * @return void
     */
    public function boot()
    {
        if (class_exists(AboutCommand::class)) {
            AboutCommand::add('Pharaonic', fn () => [
                'Has Files' => InstalledVersions::getPrettyVersion('pharaonic/laravel-has-files') ?? 'unknown',
            ]);
        }

        Event::listen(TransactionBeginning::class, fn (TransactionBeginning $event) => Resolve::transactions()->began($event));
        Event::listen(TransactionCommitted::class, fn (TransactionCommitted $event) => Resolve::transactions()->committed($event));
        Event::listen(TransactionRolledBack::class, fn (TransactionRolledBack $event) => Resolve::transactions()->rolledBack($event));

        Upload::observe(UploadInUseObserver::class);

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'files');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/files.php' => $this->app->configPath('pharaonic/files.php'),
            ], ['pharaonic', 'laravel-has-files', 'pharaonic-config', 'files-config']);

            $this->publishes([
                __DIR__.'/../database/migrations' => $this->app->databasePath('migrations'),
            ], ['pharaonic', 'laravel-has-files', 'pharaonic-migrations', 'files-migrations']);

            $this->publishes([
                __DIR__.'/../resources/lang' => $this->app->resourcePath('lang/vendor/files'),
            ], ['pharaonic', 'laravel-has-files', 'pharaonic-translations', 'files-translations']);
        }
    }
}
