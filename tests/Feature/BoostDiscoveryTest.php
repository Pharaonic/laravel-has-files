<?php

declare(strict_types=1);

/*
 * `php artisan boost:install` in an application that requires the package
 * installs its guideline and, with Boost 2, its skill. On Laravel 10 only
 * Boost 1 installs, and it has no package skills. laravel/boost is a
 * development dependency that keeps the lowest Laravel of the line, so the
 * lowest dependencies install a Boost older than 1.8 and skip this test;
 * the highest dependencies run it.
 */

use Composer\InstalledVersions;
use Illuminate\Support\Facades\File;
use Laravel\Boost\BoostServiceProvider;
use Symfony\Component\Process\Process;

beforeEach(function () {
    if (! class_exists(BoostServiceProvider::class)) {
        $this->markTestSkipped('laravel/boost is not installed with these dependencies.');
    }

    $boost = (string) InstalledVersions::getVersion('laravel/boost');

    // The documented floor: Boost 1.8 installs package guidelines.
    if (version_compare($boost, '1.8.0', '<')) {
        $this->markTestSkipped('laravel/boost '.$boost.' is older than the documented 1.8.');
    }

    $this->dir = sys_get_temp_dir().'/pharaonic-has-files-boost-'.bin2hex(random_bytes(4));
    $package = $this->dir.'/vendor/pharaonic/laravel-has-files';

    File::ensureDirectoryExists($package);
    File::ensureDirectoryExists($this->dir.'/app');
    File::copyDirectory(__DIR__.'/../../resources/boost', $package.'/resources/boost');
    File::copy(__DIR__.'/../../composer.json', $package.'/composer.json');

    File::put($this->dir.'/composer.json', (string) json_encode([
        'require' => ['pharaonic/laravel-has-files' => '*'],
    ]));
    File::put($this->dir.'/composer.lock', (string) json_encode([
        'packages' => [['name' => 'pharaonic/laravel-has-files', 'version' => '1.0.0']],
        'packages-dev' => [],
    ]));
    // A non-interactive install adds only the packages boost.json selects:
    // under `packages` on Boost 2, under `guidelines` on Boost 1.
    File::put($this->dir.'/boost.json', (string) json_encode(
        version_compare($boost, '2.0.0', '>=')
            ? ['agents' => ['claude_code'], 'guidelines' => true, 'skills' => [], 'mcp' => false, 'packages' => ['pharaonic/laravel-has-files']]
            : ['agents' => ['claude_code'], 'guidelines' => ['pharaonic/laravel-has-files']],
    ));
});

afterEach(function () {
    if (isset($this->dir)) {
        File::deleteDirectory($this->dir);
    }
});

test('boost:install installs the guideline and, with Boost 2, the skill', function () {
    $process = new Process([PHP_BINARY, __DIR__.'/../Fixtures/boost-install.php', $this->dir], $this->dir);
    $process->setTimeout(120);
    $process->run();

    expect($process->getExitCode())->toBe(0, $process->getOutput().$process->getErrorOutput());

    $guidelines = collect(['AGENTS.md', 'CLAUDE.md'])
        ->map(fn (string $file): string => $this->dir.'/'.$file)
        ->filter(fn (string $path): bool => is_file($path))
        ->map(fn (string $path): string => (string) file_get_contents($path))
        ->implode("\n");

    expect($guidelines)->toContain('pharaonic/laravel-has-files')
        ->and($guidelines)->toContain('File::make(\'cover\')');

    if (version_compare((string) InstalledVersions::getVersion('laravel/boost'), '2.0.0', '>=')) {
        expect($this->dir.'/.claude/skills/has-files-development/SKILL.md')->toBeFile();
    }
});
