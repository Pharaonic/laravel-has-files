<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Tests\Feature;

use ArrayObject;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Orchestra\Testbench\Exceptions\Handler;
use Pharaonic\Laravel\Files\Models\File;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Product;
use Pharaonic\Laravel\Files\Tests\TestCase;
use Pharaonic\Laravel\Uploader\Models\Upload;
use RuntimeException;
use Throwable;

/**
 * Clean-ups that run after a commit report their failures to the
 * application's exception handler instead of throwing at the caller.
 */
class ExceptionReportingTest extends TestCase
{
    /**
     * @var ArrayObject<int, Throwable>
     */
    private ArrayObject $reported;

    protected function setUp(): void
    {
        parent::setUp();

        $reported = $this->reported = new ArrayObject;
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
    }

    public function test_a_failed_upload_deletion_after_commit_reaches_the_application_handler(): void
    {
        $product = Product::create(['name' => 'Laptop', 'attachments' => [$this->text()]]);
        Upload::deleting(function () {
            throw new RuntimeException('Storage is down');
        });

        $product->file('attachments')->clear();

        $this->assertSame(0, File::query()->count(), 'The detach itself is committed.');
        $this->assertSame(1, Upload::query()->count(), 'The upload stays when its deletion fails.');
        $this->assertCount(1, $this->reported);
        $this->assertSame('Storage is down', $this->reported[0]->getMessage());
    }
}
