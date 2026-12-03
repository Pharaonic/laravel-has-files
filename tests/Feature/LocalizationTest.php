<?php

declare(strict_types=1);

use Illuminate\Validation\ValidationException;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Product;
use Pharaonic\Laravel\Uploader\Models\Upload;

/**
 * The validation errors a callback throws, keyed by attribute.
 *
 * @return array<string, list<string>>
 */
function validationErrorsOf(callable $callback): array
{
    try {
        $callback();
    } catch (ValidationException $e) {
        return $e->errors();
    }

    throw new RuntimeException('No validation error.');
}

afterEach(function () {
    $override = $this->app->resourcePath('lang/vendor/files/ar/validation.php');

    if (is_file($override)) {
        @unlink($override);
        @rmdir(dirname($override));
        @rmdir(dirname($override, 2));
    }
});

test('messages follow the locale of each operation', function () {
    $product = Product::create(['name' => 'Laptop']);

    $this->app->setLocale('en');
    $english = validationErrorsOf(fn () => $product->file('manual')->set($this->text()));

    $this->app->setLocale('ar');
    $arabic = validationErrorsOf(fn () => $product->file('manual')->set($this->text()));

    $this->app->setLocale('en');
    $again = validationErrorsOf(fn () => $product->file('manual')->set($this->text()));

    $this->assertSame(['manual' => ['The manual must be a file of an accepted type.']], $english);
    $this->assertSame(['manual' => ['يجب أن يكون manual ملفًا من نوع مقبول.']], $arabic);
    $this->assertSame($english, $again, 'No locale is frozen between operations.');
});

test('the application overrides the messages', function () {
    $directory = $this->app->resourcePath('lang/vendor/files/ar');
    @mkdir($directory, 0777, true);
    file_put_contents($directory.'/validation.php', "<?php\n\nreturn ['type' => 'نوع :attribute غير مسموح.'];\n");

    $this->app->setLocale('ar');
    $product = Product::create(['name' => 'Laptop']);

    $this->assertSame(
        ['manual' => ['نوع manual غير مسموح.']],
        validationErrorsOf(fn () => $product->file('manual')->set($this->text())),
    );
    $this->assertSame('يحتوي manual على هذا الملف بالفعل.', __('files::validation.duplicate', ['attribute' => 'manual']), 'Keys left out of the override keep the package message.');
});

test('an upload deleted before it is locked is reported in the locale', function () {
    $this->app->setLocale('ar');
    $product = Product::create(['name' => 'Laptop']);
    $upload = upload($this->text());
    Upload::query()->whereKey($upload->getKey())->delete();

    $this->assertSame(
        ['attachments' => ['يشير attachments إلى ملف مرفوع غير موجود.']],
        validationErrorsOf(fn () => $product->file('attachments')->add($upload)),
    );
});
