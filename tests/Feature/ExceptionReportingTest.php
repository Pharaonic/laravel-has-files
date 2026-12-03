<?php

declare(strict_types=1);

use Illuminate\Contracts\Debug\ExceptionHandler;
use Orchestra\Testbench\Exceptions\Handler;
use Pharaonic\Laravel\Files\Models\File;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Product;
use Pharaonic\Laravel\Uploader\Models\Upload;

/*
 * Clean-ups that run after a commit report their failures to the
 * application's exception handler instead of throwing at the caller.
 */

test('a failed upload deletion after commit reaches the application handler', function () {
    $reported = new ArrayObject;
    $this->app->singleton(ExceptionHandler::class, fn ($app) => new class($app, $reported) extends Handler
    {
        /**
         * @param  ArrayObject<int, Throwable>  $reported
         */
        public function __construct($app, private ArrayObject $reported)
        {
            parent::__construct($app);
        }

        public function report(Throwable $e)
        {
            $this->reported->append($e);
        }
    });

    $product = Product::create(['name' => 'Laptop', 'attachments' => [$this->text()]]);
    Upload::deleting(function () {
        throw new RuntimeException('Storage is down');
    });

    $product->file('attachments')->clear();

    $this->assertSame(0, File::query()->count(), 'The detach itself is committed.');
    $this->assertSame(1, Upload::query()->count(), 'The upload stays when its deletion fails.');
    $this->assertCount(1, $reported);
    $this->assertSame('Storage is down', $reported[0]->getMessage());
});
