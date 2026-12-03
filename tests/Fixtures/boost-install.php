<?php

declare(strict_types=1);

/*
 * Runs `boost:install` for the application at <project-dir>, in a separate
 * process because Boost turns itself off while unit tests run. Used by
 * BoostDiscoveryTest:
 *
 *   php tests/Fixtures/boost-install.php <project-dir>
 *
 * Prints the command output and exits with its exit code.
 */

use Composer\InstalledVersions;
use Illuminate\Contracts\Console\Kernel;
use Laravel\Boost\BoostServiceProvider;
use Orchestra\Testbench\Foundation\Application;
use Pharaonic\Laravel\Files\Tests\TestCase;

require __DIR__.'/../../vendor/autoload.php';

[, $project] = $argv;

// Boost writes some files relative to the working directory.
chdir($project);

$_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'local';
putenv('APP_ENV=local');

$app = Application::create(options: ['extra' => ['providers' => [...TestCase::providers(), BoostServiceProvider::class]]]);
$app->setBasePath($project);

$kernel = $app->make(Kernel::class);
// Boost 2 asks which features to install; Boost 1 installs the guidelines
// unless told to skip them, and needs an editor unless the MCP is skipped.
$options = version_compare((string) InstalledVersions::getVersion('laravel/boost'), '2.0.0', '>=')
    ? ['--guidelines' => true, '--skills' => true]
    : ['--ignore-mcp' => true];

$code = $kernel->call('boost:install', [...$options, '--no-interaction' => true]);
echo $kernel->output();

exit($code);
