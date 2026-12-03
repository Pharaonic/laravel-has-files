<?php

declare(strict_types=1);

/*
 * A separate PHP process that adds files to one product, for the
 * competing-writer tests: php add-files.php <product id> <count> <label>
 */

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Orchestra\Testbench\TestCase;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Product;

require __DIR__.'/../../../vendor/autoload.php';

$writer = new class('writer') extends TestCase
{
    protected function getPackageProviders($app)
    {
        return \Pharaonic\Laravel\Files\Tests\TestCase::providers();
    }

    protected function getEnvironmentSetUp($app)
    {
        \Pharaonic\Laravel\Files\Tests\TestCase::configure($app);
    }

    public function write(int $id, int $count, string $label): void
    {
        $this->setUp();
        Storage::fake('local');

        $product = Product::query()->findOrFail($id);

        for ($i = 1; $i <= $count; $i++) {
            $path = tempnam(sys_get_temp_dir(), 'race');
            file_put_contents((string) $path, "{$label} {$i}\n");

            $product->file('attachments')->add(new UploadedFile((string) $path, "{$label}-{$i}.txt", null, null, true));
            @unlink((string) $path);
        }
    }
};

$writer->write((int) $argv[1], (int) $argv[2], (string) $argv[3]);
