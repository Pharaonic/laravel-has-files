<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Pharaonic\Laravel\Files\Definitions\File as Definition;
use Pharaonic\Laravel\Files\Fileables\MultipleFiles;
use Pharaonic\Laravel\Files\Models\File;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Product;
use Pharaonic\Laravel\Uploader\Models\Upload;

afterEach(function () {
    Product::$extra = [];
});

/**
 * @return array<int, int>
 */
function order(MultipleFiles $files): array
{
    return $files->get()->map(fn (File $file) => $file->position)->all();
}

/**
 * @return list<string>
 */
function names(MultipleFiles $files): array
{
    return array_values($files->get()->map(fn (File $file) => (string) $file->upload?->name)->all());
}

test('an empty fileable', function () {
    $product = Product::create(['name' => 'Laptop']);

    $this->assertInstanceOf(MultipleFiles::class, $product->file('gallery'));
    $this->assertInstanceOf(Collection::class, $product->file('gallery')->get());
    $this->assertFalse($product->file('gallery')->exists());
    $this->assertCount(0, $product->file('gallery'));
    $this->assertNull($product->file('gallery')->first());
    $this->assertNull($product->file('gallery')->last());
    $this->assertNull($product->file('gallery')->at(1));
    $this->assertNull($product->file('gallery')->find(1));
    $this->assertSame([], iterator_to_array($product->file('gallery')));
});

test('files are appended in order', function () {
    $product = Product::create(['name' => 'Laptop']);

    $product->file('gallery')->add($this->image('a.jpg'));
    $product->file('gallery')->addMany([$this->image('b.jpg'), $this->image('c.jpg')]);

    $this->assertSame(['a.jpg', 'b.jpg', 'c.jpg'], names($product->file('gallery')));
    $this->assertSame([1, 2, 3], order($product->file('gallery')));
    $this->assertSame(3, $product->file('gallery')->count());
    $this->assertSame('a.jpg', $product->file('gallery')->first()?->upload?->name);
    $this->assertSame('c.jpg', $product->file('gallery')->last()?->upload?->name);
    $this->assertSame('b.jpg', $product->file('gallery')->at(2)?->upload?->name);
    $this->assertSame(['c.jpg', 'b.jpg', 'a.jpg'], names($product->file('gallery')->reverse()));
    $this->assertSame(3, $product->file('gallery')->reverse()->at(3)?->position, 'Views keep the stored positions.');

    foreach ($product->file('gallery') as $index => $file) {
        $this->assertSame($index + 1, $file->position);
    }

    $this->assertSame([], $product->file('gallery')->addMany([])->all());
});

test('files can be added at a position', function () {
    $product = Product::create(['name' => 'Laptop']);
    $product->file('gallery')->addMany([$this->image('a.jpg'), $this->image('b.jpg')]);

    $c = $product->file('gallery')->add($this->image('c.jpg'), position: 2);
    $this->assertSame(2, $c->position);

    $d = $product->file('gallery')->prepend($this->image('d.jpg'));
    $this->assertSame(1, $d->position);

    $product->file('gallery')->add($this->image('e.jpg'), position: 5);

    $this->assertSame(['d.jpg', 'a.jpg', 'c.jpg', 'b.jpg', 'e.jpg'], names($product->file('gallery')));
    $this->assertSame([1, 2, 3, 4, 5], order($product->file('gallery')));
});

test('an invalid position is rejected', function () {
    $product = Product::create(['name' => 'Laptop']);
    $product->file('gallery')->add($this->image());

    $this->expectException(InvalidArgumentException::class);
    $product->file('gallery')->add($this->image(), position: 3);
});

test('the file limit counts every file', function () {
    $product = Product::create(['name' => 'Laptop']);
    $product->file('gallery')->addMany([$this->image(), $this->image(), $this->image(), $this->image()]);
    $product->file('gallery')->disable();

    try {
        $product->file('gallery')->addMany([$this->image(), $this->image()]);
        $this->fail('The limit ignored inactive files.');
    } catch (ValidationException $e) {
        $this->assertSame('The gallery may not have more than 5 files.', $e->errors()['gallery'][0]);
    }

    $this->assertSame(4, $product->file('gallery')->count());
    $this->assertSame(4, Upload::query()->count(), 'Nothing was stored for the rejected batch.');
});

test('set replaces and clear empties', function () {
    $product = Product::create(['name' => 'Laptop']);
    $product->file('gallery')->addMany([$this->image('a.jpg'), $this->image('b.jpg')]);

    $files = $product->file('gallery')->set([$this->image('c.jpg')]);

    $this->assertCount(1, $files);
    $this->assertSame(['c.jpg'], names($product->file('gallery')));
    $this->assertSame(1, Upload::query()->count());

    $product->file('gallery')->set([]);
    $this->assertFalse($product->file('gallery')->exists());

    $product->file('gallery')->add($this->image());
    $product->file('gallery')->clear();
    $this->assertSame(0, File::query()->count());
});

test('an invalid batch changes nothing', function () {
    $product = Product::create(['name' => 'Laptop']);
    $product->file('gallery')->add($this->image('a.jpg'));

    try {
        $product->file('gallery')->set([$this->image('b.jpg'), $this->pdf()]);
        $this->fail('The PDF was accepted.');
    } catch (ValidationException $e) {
        $this->assertArrayHasKey('gallery.1', $e->errors());
    }

    $this->assertSame(['a.jpg'], names($product->file('gallery')));
    $this->assertSame(1, Upload::query()->count());
});

test('find uses attachment ids of this fileable only', function () {
    $product = Product::create(['name' => 'Laptop']);
    $other = Product::create(['name' => 'Phone']);
    $file = $product->file('gallery')->add($this->image());
    $foreign = $other->file('gallery')->add($this->image());
    $attachment = $product->file('attachments')->add($this->text());

    $this->assertSame($file->id, $product->file('gallery')->find($file->id)?->id);
    $this->assertSame($file->id, $product->file('gallery')->find((string) $file->id)?->id);
    $this->assertNull($product->file('gallery')->find($foreign->id));
    $this->assertNull($product->file('gallery')->find($attachment->id));
    $this->assertNull($product->file('gallery')->find($file->upload_id + 100));

    $this->expectException(ModelNotFoundException::class);
    $product->file('gallery')->findOrFail($foreign->id);
});

test('activation per file and in bulk', function () {
    $product = Product::create(['name' => 'Laptop']);
    $files = $product->file('gallery')->addMany([$this->image('a.jpg'), $this->image('b.jpg'), $this->image('c.jpg')]);

    $product->file('gallery')->findOrFail($files[1]->id)->disable();

    $this->assertSame(['a.jpg', 'c.jpg'], names($product->file('gallery')->active()));
    $this->assertSame(['b.jpg'], names($product->file('gallery')->inactive()));
    $this->assertSame([1, 2, 3], order($product->file('gallery')), 'Disabling keeps the position.');
    $this->assertNull($product->file('gallery')->active()->at(2));

    $product->file('gallery')->disable();
    $this->assertSame(0, $product->file('gallery')->active()->count());

    $product->file('gallery')->enable();
    $this->assertSame(3, $product->file('gallery')->active()->count());

    $added = $product->file('gallery')->add($this->image('d.jpg'));
    $this->assertTrue($added->is_active);
});

test('one upload can be active for one owner and inactive for another', function () {
    $upload = upload($this->image());
    $first = Product::create(['name' => 'One']);
    $second = Product::create(['name' => 'Two']);

    $first->file('gallery')->add($upload)->disable();
    $second->file('gallery')->add($upload);

    $this->assertFalse($first->file('gallery')->first()?->is_active);
    $this->assertTrue($second->file('gallery')->first()?->is_active);
});

test('views are read only and do not leak', function () {
    $product = Product::create(['name' => 'Laptop']);
    $product->file('gallery')->addMany([$this->image(), $this->image()]);
    $product->file('gallery')->first()?->disable();

    $gallery = $product->file('gallery');
    $active = $gallery->active();

    $this->assertSame(2, $gallery->count(), 'The fileable is not filtered by its views.');
    $this->assertSame(1, $active->count());
    $this->assertSame(1, $active->inactive()->count(), 'The last activation filter wins.');
    $this->assertSame(1, $active->count(), 'Chaining returns a new view.');

    $this->expectException(LogicException::class);
    $active->disable();
});

test('reorder takes every id once', function () {
    $product = Product::create(['name' => 'Laptop']);
    $files = $product->file('gallery')->addMany([$this->image('a.jpg'), $this->image('b.jpg'), $this->image('c.jpg')]);
    [$a, $b, $c] = [$files[0]->id, $files[1]->id, $files[2]->id];

    $product->file('gallery')->reorder([$c, (string) $a, $b]);
    $this->assertSame(['c.jpg', 'a.jpg', 'b.jpg'], names($product->file('gallery')));
    $this->assertSame([1, 2, 3], order($product->file('gallery')));

    $other = Product::create(['name' => 'Phone'])->file('gallery')->add($this->image());

    foreach ([[$a, $b], [$a, $b, $b], [$a, $b, $other->id], [$a, $b, $c, $other->id], ['x', $a, $b]] as $invalid) {
        try {
            $product->file('gallery')->reorder($invalid);
            $this->fail('An invalid order was accepted.');
        } catch (InvalidArgumentException $e) {
            $this->assertSame(['c.jpg', 'a.jpg', 'b.jpg'], names($product->file('gallery')));
        }
    }
});

test('moves', function () {
    $product = Product::create(['name' => 'Laptop']);
    $product->file('gallery')->addMany([$this->image('a.jpg'), $this->image('b.jpg'), $this->image('c.jpg'), $this->image('d.jpg')]);

    $c = $product->file('gallery')->at(3);
    $this->assertNotNull($c);

    $c->moveTo(1);
    $this->assertSame(['c.jpg', 'a.jpg', 'b.jpg', 'd.jpg'], names($product->file('gallery')));
    $this->assertSame(1, $c->position);

    $c->moveDown();
    $this->assertSame(['a.jpg', 'c.jpg', 'b.jpg', 'd.jpg'], names($product->file('gallery')));

    $c->moveToLast();
    $this->assertSame(['a.jpg', 'b.jpg', 'd.jpg', 'c.jpg'], names($product->file('gallery')));

    $c->moveDown();
    $this->assertSame(4, $c->position, 'Moving down from the end changes nothing.');

    $c->moveUp();
    $this->assertSame(['a.jpg', 'b.jpg', 'c.jpg', 'd.jpg'], names($product->file('gallery')));

    $c->moveToFirst();
    $c->moveUp();
    $this->assertSame(['c.jpg', 'a.jpg', 'b.jpg', 'd.jpg'], names($product->file('gallery')));
    $this->assertSame([1, 2, 3, 4], order($product->file('gallery')));

    $this->expectException(InvalidArgumentException::class);
    $c->moveTo(5);
});

test('moving a file removed since it was read changes nothing', function () {
    $product = Product::create(['name' => 'Laptop', 'gallery' => [$this->image('a.jpg'), $this->image('b.jpg'), $this->image('c.jpg')]]);
    $stale = $product->file('gallery')->get()[1];
    Product::query()->findOrFail($product->id)->file('gallery')->findOrFail($stale->id)->remove();

    try {
        $stale->moveTo(1);
        $this->fail('A removed file was moved.');
    } catch (ModelNotFoundException $e) {
        $this->assertSame([$stale->id], $e->getIds());
    }

    $this->assertSame([1, 2], $product->file('gallery')->get()->pluck('position')->all());
    $this->assertSame(3, $product->file('gallery')->add($this->image('d.jpg'))->position);
});

test('removing closes the gap', function () {
    $product = Product::create(['name' => 'Laptop']);
    $files = $product->file('gallery')->addMany([$this->image('a.jpg'), $this->image('b.jpg'), $this->image('c.jpg')]);

    $found = $product->file('gallery')->findOrFail($files[0]->id);
    $found->remove();

    $this->assertSame(['b.jpg', 'c.jpg'], names($product->file('gallery')));
    $this->assertSame([1, 2], order($product->file('gallery')));
    $this->assertFalse($found->exists);
    $this->assertNull(Upload::query()->find($files[0]->upload_id));
});

test('duplicates are refused unless allowed', function () {
    Product::$extra = [Definition::make('repeats')->multiple()->allowDuplicates()];
    $upload = upload($this->image());
    $product = Product::create(['name' => 'Laptop']);

    $product->file('gallery')->add($upload);

    try {
        $product->file('gallery')->add($upload);
        $this->fail('A duplicate was accepted.');
    } catch (ValidationException $e) {
        $this->assertSame('The gallery.0 already contains this file.', $e->errors()['gallery.0'][0]);
    }

    try {
        $product->file('gallery')->set([$upload, $upload]);
        $this->fail('A duplicate in one batch was accepted.');
    } catch (ValidationException $e) {
        $this->assertArrayHasKey('gallery.1', $e->errors());
    }

    $product->file('repeats')->addMany([$upload, $upload]);
    $this->assertSame(2, $product->file('repeats')->count());
});

test('only files and uploads are accepted', function () {
    $product = Product::create(['name' => 'Laptop']);

    $this->expectException(InvalidArgumentException::class);
    $product->file('attachments')->addMany(['/etc/passwd']); // @phpstan-ignore-line
});

test('a mixed fileable shares one order and limits each type', function () {
    $product = Product::create(['name' => 'Laptop']);

    $product->file('media')->addMany([$this->image('a.jpg'), $this->pdf('b.pdf'), $this->image('c.jpg')]);

    $this->assertSame(['a.jpg', 'b.pdf', 'c.jpg'], names($product->file('media')));
    $this->assertSame(['a.jpg', 'c.jpg'], names($product->file('media')->images()));
    $this->assertSame(['b.pdf'], names($product->file('media')->documents()));
    $this->assertSame('b.pdf', $product->file('media')->documents()->first()?->upload?->name);
    $this->assertSame(0, $product->file('media')->videos()->count());
    $this->assertSame(2, $product->file('media')->images()->active()->count());

    try {
        $product->file('media')->addMany([$this->image(), $this->image()]);
        $this->fail('The image limit was ignored.');
    } catch (ValidationException $e) {
        $this->assertSame('The media may not have more than 3 image files.', $e->errors()['media'][0]);
    }

    foreach ([$this->text(), $this->mp4Header()] as $unlisted) {
        try {
            $product->file('media')->add($unlisted);
            $this->fail('A type the mixed fileable does not list was accepted.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('media.0', $e->errors());
        }
    }
});

test('unrestricted fileables take any type', function () {
    $product = Product::create(['name' => 'Laptop']);

    $product->file('attachments')->addMany([$this->text(), $this->gzip(), $this->pdf(), $this->image()]);

    $this->assertSame(['document', 'archive', 'document', 'image'], $product->file('attachments')->get()->pluck('type')->all());
    $this->assertSame(1, $product->file('attachments')->archives()->count());
});

test('typed fileables', function () {
    $product = Product::create(['name' => 'Laptop']);

    $product->file('archives')->add($this->gzip());
    $product->file('intro')->set($this->mp4Header());

    $this->assertSame(1, $product->file('archives')->count());
    $this->assertSame('video', $product->file('intro')->type);

    $this->expectException(ValidationException::class);
    $product->file('archives')->add($this->pdf());
});
