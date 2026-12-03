<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Pharaonic\Laravel\Files\Definitions\File as Definition;
use Pharaonic\Laravel\Files\Fileables\SingleFile;
use Pharaonic\Laravel\Files\Models\File;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Product;
use Pharaonic\Laravel\Uploader\Models\Upload;

afterEach(function () {
    Product::$extra = [];
});

test('an empty fileable returns a handler', function () {
    $product = Product::create(['name' => 'Laptop']);

    $this->assertInstanceOf(SingleFile::class, $product->file('cover'));
    $this->assertInstanceOf(SingleFile::class, $product->file('cover'));
    $this->assertNull($product->file('cover')->get());
    $this->assertFalse($product->file('cover')->exists());
    $this->assertFalse($product->file('cover')->isActive());
    $this->assertNull($product->file('cover')->thumbnail);
    $this->assertNull($product->file('cover')->meta);
    $this->assertNull($product->file('cover')->size);
    $this->assertNull($product->file('cover')->is_active);
    $this->assertSame('https://example.com/cover.png', $product->file('cover')->url);
    $this->assertSame(0, File::query()->count());
});

test('empty mutations', function () {
    $product = Product::create(['name' => 'Laptop']);

    $product->file('cover')->enable()->disable()->toggle()->remove();
    $this->assertSame(0, File::query()->count());

    $this->expectException(ModelNotFoundException::class);
    $product->file('cover')->setMeta(['alt' => 'Front']);
});

test('set attaches and reads the file', function () {
    $product = Product::create(['name' => 'Laptop']);
    $file = $product->file('cover')->set($this->image());

    $this->assertTrue($file->exists);
    $this->assertSame('cover', $file->name);
    $this->assertSame(1, $file->position);
    $this->assertTrue($file->is_active);
    $this->assertTrue($file->owns_upload);
    $this->assertSame('image', $file->type);
    $this->assertTrue($product->file('cover')->exists());
    $this->assertTrue($product->file('cover')->isActive());
    $this->assertSame($file->id, $product->file('cover')->id);
    $this->assertSame($file->upload?->url, $product->file('cover')->url);
    $this->assertSame('image/jpeg', $product->file('cover')->mime);
    $this->assertContains($product->file('cover')->extension, ['jpg', 'jpeg'], 'Older Symfony releases guess jpeg.');
    $this->assertIsInt($product->file('cover')->size);
    $this->assertNull($product->file('cover')->thumbnail);
    $this->assertTrue(isset($product->file('cover')->url));
    $this->assertFalse(isset($product->file('cover')->thumbnail));
    Storage::disk('local')->assertExists((string) $file->upload?->path);
});

test('replacing detaches the old file and deletes the upload it created', function () {
    $product = Product::create(['name' => 'Laptop']);
    $old = $product->file('cover')->set($this->image('old.jpg'));
    $oldPath = (string) $old->upload?->path;

    $new = $product->file('cover')->set($this->image('new.jpg'));

    $this->assertSame(1, File::query()->count());
    $this->assertSame($new->id, $product->file('cover')->get()?->id);
    $this->assertSame(1, $new->position);
    $this->assertNull(Upload::query()->find($old->upload_id));
    Storage::disk('local')->assertMissing($oldPath);
});

test('a reused upload is never deleted', function () {
    $upload = upload($this->image());
    $product = Product::create(['name' => 'Laptop']);

    $file = $product->file('cover')->set($upload);
    $this->assertFalse($file->owns_upload);

    $product->file('cover')->remove();

    $this->assertFalse($product->file('cover')->exists());
    $this->assertNotNull(Upload::query()->find($upload->id));
    Storage::disk('local')->assertExists($upload->path);
});

test('an upload shared by two owners survives until the last file is removed', function () {
    $first = Product::create(['name' => 'One']);
    $second = Product::create(['name' => 'Two']);
    $file = $first->file('cover')->set($this->image());
    $second->file('cover')->set($file->upload ?? upload($this->image()));

    $first->file('cover')->remove();
    $this->assertNotNull(Upload::query()->find($file->upload_id));

    $second->file('cover')->remove();
    $this->assertNotNull(Upload::query()->find($file->upload_id), 'The second file did not create the upload.');
});

test('keep uploads keeps the created upload', function () {
    Product::$extra = [Definition::make('logo')->keepUploads()];
    $product = Product::create(['name' => 'Laptop']);

    $file = $product->file('logo')->set($this->image());
    $product->file('logo')->remove();

    $this->assertNotNull(Upload::query()->find($file->upload_id));
});

test('activation and metadata', function () {
    $product = Product::create(['name' => 'Laptop']);
    $product->file('cover')->set($this->image());

    $product->file('cover')->disable();
    $this->assertFalse($product->file('cover')->isActive());
    $this->assertFalse($product->file('cover')->is_active);

    $product->file('cover')->toggle();
    $this->assertTrue($product->file('cover')->isActive());

    $product->file('cover')->setMeta(['alt' => 'Front view', 'credits' => ['by' => 'Raggi', 'tags' => ['a', 'b']]]);
    $meta = $product->file('cover')->meta;
    $this->assertSame('Front view', $meta?->alt);
    $this->assertSame(['a', 'b'], $meta?->credits->tags);

    $product->file('cover')->setMeta(['caption' => 'Only this']);
    $this->assertSame(['caption' => 'Only this'], (array) $product->file('cover')->meta);

    $product->file('cover')->setMeta([]);
    $this->assertEquals(new \stdClass, $product->file('cover')->meta);
    $this->assertSame('{}', File::query()->toBase()->value('meta'));

    $product->file('cover')->setMeta(null);
    $this->assertNull($product->file('cover')->meta);
});

test('metadata must be an object', function () {
    $product = Product::create(['name' => 'Laptop']);
    $product->file('cover')->set($this->image());

    $this->expectException(InvalidArgumentException::class);
    $product->file('cover')->setMeta(['a', 'b']);
});

test('the type is checked from the content', function () {
    $product = Product::create(['name' => 'Laptop']);

    try {
        $product->file('cover')->set($this->realFile('photo.jpg', "<?php echo 'not an image';"));
        $this->fail('A PHP file named .jpg was accepted.');
    } catch (ValidationException $e) {
        $this->assertArrayHasKey('cover', $e->errors());
        $this->assertSame('The cover must be a file of an accepted type.', $e->errors()['cover'][0]);
    }

    $this->assertSame(0, File::query()->count());
    $this->assertSame(0, Upload::query()->count());
});

test('an existing upload is validated too', function () {
    $product = Product::create(['name' => 'Laptop']);
    $pdf = upload($this->pdf());

    $this->expectException(ValidationException::class);
    $product->file('cover')->set($pdf);
});

test('the accepted mime types restrict the type', function () {
    $product = Product::create(['name' => 'Laptop']);

    $this->assertSame('application/pdf', $product->file('manual')->set($this->pdf())->mime);

    $this->expectException(ValidationException::class);
    $product->file('manual')->set($this->text());
});

test('the size limit', function () {
    Product::$extra = [Definition::make('tiny')->maxSize(10)];
    $product = Product::create(['name' => 'Laptop']);

    try {
        $product->file('tiny')->set($this->text('a.txt', str_repeat('a', 11)));
        $this->fail('A file above the limit was accepted.');
    } catch (ValidationException $e) {
        $this->assertSame('The tiny may not be greater than 1 kilobytes.', $e->errors()['tiny'][0]);
    }

    $this->assertSame(10, $product->file('tiny')->set($this->text('b.txt', str_repeat('b', 10)))->size);
});

test('rules and callbacks', function () {
    Product::$extra = [
        Definition::make('ruled')->rules('max:1'),
        Definition::make('checked')->validateUsing(fn ($input, $owner) => $owner instanceof Product && $owner->name === 'Allowed'),
    ];
    $product = Product::create(['name' => 'Laptop']);

    try {
        $product->file('ruled')->set($this->text('a.txt', str_repeat('a', 2048)));
        $this->fail('The rules were not applied.');
    } catch (ValidationException $e) {
        $this->assertArrayHasKey('ruled', $e->errors());
    }

    try {
        $product->file('checked')->set($this->text());
        $this->fail('The callback was not applied.');
    } catch (ValidationException $e) {
        $this->assertSame('The checked is invalid.', $e->errors()['checked'][0]);
    }

    $product->name = 'Allowed';
    $this->assertTrue($product->file('checked')->set($this->text())->exists);
});

test('reuse authorization', function () {
    Product::$extra = [Definition::make('shared')->authorizeReuse(fn (Upload $upload) => $upload->name === 'mine.txt')];
    $product = Product::create(['name' => 'Laptop']);

    $this->assertTrue($product->file('shared')->set(upload($this->text('mine.txt')))->exists);
    $this->assertTrue($product->file('shared')->set($this->text('new.txt'))->exists, 'New files need no reuse authorization.');

    $this->expectException(ValidationException::class);
    $product->file('shared')->set(upload($this->text('theirs.txt')));
});

test('an unsaved upload is rejected', function () {
    $product = Product::create(['name' => 'Laptop']);

    $this->expectException(ValidationException::class);
    $product->file('attachments')->add(new Upload);
});

test('writes need a saved model', function () {
    $this->expectException(LogicException::class);
    $this->expectExceptionMessage('Save the');

    (new Product)->file('cover')->set($this->image());
});

test('an unknown property is an error', function () {
    $this->expectException(InvalidArgumentException::class);

    Product::create(['name' => 'Laptop'])->file('cover')->path;
});

test('an unknown fileable is an error', function () {
    $this->expectException(InvalidArgumentException::class);
    $this->expectExceptionMessage('has no [poster] fileable');

    Product::create(['name' => 'Laptop'])->file('poster');
});

test('ordering a single fileable is refused', function () {
    $product = Product::create(['name' => 'Laptop']);
    $file = $product->file('cover')->set($this->image());

    $this->expectException(LogicException::class);
    $file->moveTo(1);
});

test('a closure fallback receives the owner', function () {
    Product::$extra = [Definition::make('poster')->fallback(fn (Product $product) => '/posters/'.$product->name.'.png')];

    $this->assertSame('/posters/Laptop.png', Product::create(['name' => 'Laptop'])->file('poster')->url);
});

test('temporary urls follow the uploader', function () {
    $product = Product::create(['name' => 'Laptop']);
    $this->assertNull($product->file('cover')->temporaryUrl());

    $file = $product->file('cover')->set($this->image());

    // From Laravel 9, Storage::fake() builds temporary URLs for the fake disk.
    Carbon::setTestNow(Carbon::now());
    $this->assertSame($file->upload?->temporaryUrl(5), $product->file('cover')->temporaryUrl(5));
    Carbon::setTestNow();
});
