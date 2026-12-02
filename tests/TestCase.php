<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Pharaonic\Laravel\Files\FilesServiceProvider;
use Pharaonic\Laravel\Readable\ReadableServiceProvider;
use Pharaonic\Laravel\Uploader\UploaderServiceProvider;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    /**
     * @var list<string>
     */
    private array $temporaryFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->createFixtureTables();
    }

    protected function tearDown(): void
    {
        foreach ($this->temporaryFiles as $file) {
            @unlink($file);
        }

        parent::tearDown();
    }

    protected function getPackageProviders($app)
    {
        return self::providers();
    }

    protected function getEnvironmentSetUp($app)
    {
        self::configure($app);
    }

    /**
     * @return list<class-string>
     */
    public static function providers(): array
    {
        return [
            ImageServiceProvider::class,
            ReadableServiceProvider::class,
            UploaderServiceProvider::class,
            FilesServiceProvider::class,
        ];
    }

    /**
     * The configuration shared by the tests and the processes they start.
     *
     * @param  \Illuminate\Foundation\Application  $app
     */
    public static function configure($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', self::connection());
        $app['config']->set('pharaonic.uploader.disk', 'local');
    }

    /**
     * @return array<string, mixed>
     */
    public static function connection(): array
    {
        $engine = getenv('FILES_DB') ?: 'sqlite';

        if ($engine === 'sqlite') {
            return ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true];
        }

        $env = fn (string $key, string $default): string => getenv('FILES_DB_'.$key) ?: $default;

        return [
            'driver' => $engine === 'mariadb' ? 'mysql' : $engine,
            'host' => $env('HOST', '127.0.0.1'),
            'port' => $env('PORT', $engine === 'pgsql' ? '5432' : '3306'),
            'database' => $env('DATABASE', 'files'),
            'username' => $env('USERNAME', $engine === 'pgsql' ? 'postgres' : 'root'),
            'password' => $env('PASSWORD', ''),
            'charset' => $engine === 'pgsql' ? 'utf8' : 'utf8mb4',
            'collation' => $engine === 'pgsql' ? null : 'utf8mb4_unicode_ci',
            'prefix' => '',
            'schema' => 'public',
        ];
    }

    protected function engine(): string
    {
        return getenv('FILES_DB') ?: 'sqlite';
    }

    public function refreshDatabase()
    {
        if ($this->usingInMemoryDatabase()) {
            $this->refreshInMemoryDatabase();

            return;
        }

        // After-commit callbacks need real commits, so tests are not wrapped in a transaction.
        $this->artisan('migrate:fresh');
    }

    protected function createFixtureTables(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name')->nullable();
            $table->timestamps();
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('title')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    protected function realFile(string $name, string $content): UploadedFile
    {
        return new UploadedFile($this->temporaryFile($name, $content), $name, null, null, true);
    }

    protected function temporaryFile(string $name, string $content): string
    {
        $directory = sys_get_temp_dir().'/pharaonic-files-tests/'.bin2hex(random_bytes(6));
        @mkdir($directory, 0777, true);

        $path = $directory.'/'.$name;
        file_put_contents($path, $content);

        return $this->temporaryFiles[] = $path;
    }

    protected function image(string $name = 'photo.jpg', int $width = 800, int $height = 600): UploadedFile
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('The gd extension is not loaded.');
        }

        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 30, 120, 200));
        $path = $this->temporaryFile($name, '');

        switch (strtolower(pathinfo($name, PATHINFO_EXTENSION))) {
            case 'png':
                imagepng($image, $path);

                break;
            case 'gif':
                imagegif($image, $path);

                break;
            default:
                imagejpeg($image, $path, 90);
        }

        imagedestroy($image);

        return new UploadedFile($path, $name, null, null, true);
    }

    protected function pdf(string $name = 'manual.pdf'): UploadedFile
    {
        return $this->realFile($name, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n");
    }

    protected function text(string $name = 'notes.txt', string $content = "Some plain notes.\n"): UploadedFile
    {
        return $this->realFile($name, $content);
    }

    protected function gzip(string $name = 'backup.gz'): UploadedFile
    {
        return $this->realFile($name, (string) gzencode(str_repeat('archive ', 50)));
    }

    /**
     * A file the content sniffer reads as video/mp4, without FFmpeg.
     */
    protected function mp4Header(string $name = 'clip.mp4'): UploadedFile
    {
        return $this->realFile($name, "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat("\x00", 64));
    }

    protected function ffmpeg(): bool
    {
        return (new \Pharaonic\Laravel\Uploader\Processing\Ffmpeg)->available();
    }

    /**
     * @param  list<string>  $arguments
     */
    protected function media(string $name, array $arguments, bool $video = true, bool $audio = true): UploadedFile
    {
        if (! $this->ffmpeg()) {
            $this->markTestSkipped('FFmpeg and FFprobe are not installed.');
        }

        $path = $this->temporaryFile($name, '');
        $command = ['ffmpeg', '-hide_banner', '-loglevel', 'error', '-y'];

        if ($video) {
            array_push($command, '-f', 'lavfi', '-i', 'testsrc=duration=2:size=320x240:rate=10');
        }

        if ($audio) {
            array_push($command, '-f', 'lavfi', '-i', 'sine=frequency=440:duration=2');
        }

        $process = proc_open(array_merge($command, $arguments, [$path]), [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        $this->assertIsResource($process);
        stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        $this->assertSame(0, proc_close($process), (string) $error);

        return new UploadedFile($path, $name, null, null, true);
    }
}
