<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Tests\Feature;

use Illuminate\Validation\ValidationException;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Product;
use Pharaonic\Laravel\Files\Tests\TestCase;
use Pharaonic\Laravel\Uploader\Models\Upload;

class LocalizationTest extends TestCase
{
    private ?string $override = null;

    protected function tearDown(): void
    {
        if ($this->override !== null) {
            @unlink($this->override);
            @rmdir(dirname($this->override));
            @rmdir(dirname($this->override, 2));
        }

        parent::tearDown();
    }

    /**
     * @return array<string, list<string>>
     */
    private function errorsOf(callable $callback): array
    {
        try {
            $callback();
        } catch (ValidationException $e) {
            return $e->errors();
        }

        $this->fail('No validation error.');
    }

    public function test_messages_follow_the_locale_of_each_operation(): void
    {
        $product = Product::create(['name' => 'Laptop']);

        $this->app->setLocale('en');
        $english = $this->errorsOf(fn () => $product->file('manual')->set($this->text()));

        $this->app->setLocale('ar');
        $arabic = $this->errorsOf(fn () => $product->file('manual')->set($this->text()));

        $this->app->setLocale('en');
        $again = $this->errorsOf(fn () => $product->file('manual')->set($this->text()));

        $this->assertSame(['manual' => ['The manual must be a file of an accepted type.']], $english);
        $this->assertSame(['manual' => ['يجب أن يكون manual ملفًا من نوع مقبول.']], $arabic);
        $this->assertSame($english, $again, 'No locale is frozen between operations.');
    }

    public function test_the_application_overrides_the_messages(): void
    {
        $directory = $this->app->resourcePath('lang/vendor/files/ar');
        @mkdir($directory, 0777, true);
        $this->override = $directory.'/validation.php';
        file_put_contents($this->override, "<?php\n\nreturn ['type' => 'نوع :attribute غير مسموح.'];\n");

        $this->app->setLocale('ar');
        $product = Product::create(['name' => 'Laptop']);

        $this->assertSame(
            ['manual' => ['نوع manual غير مسموح.']],
            $this->errorsOf(fn () => $product->file('manual')->set($this->text())),
        );
        $this->assertSame('يحتوي manual على هذا الملف بالفعل.', __('files::validation.duplicate', ['attribute' => 'manual']), 'Keys left out of the override keep the package message.');
    }

    public function test_an_upload_deleted_before_it_is_locked_is_reported_in_the_locale(): void
    {
        $this->app->setLocale('ar');
        $product = Product::create(['name' => 'Laptop']);
        $upload = upload($this->text());
        Upload::query()->whereKey($upload->getKey())->delete();

        $this->assertSame(
            ['attachments' => ['يشير attachments إلى ملف مرفوع غير موجود.']],
            $this->errorsOf(fn () => $product->file('attachments')->add($upload)),
        );
    }
}
