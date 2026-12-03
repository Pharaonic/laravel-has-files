<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Relations\Relation;
use Pharaonic\Laravel\Files\Exceptions\UploadInUseException;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\ActiveFile;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\CustomFile;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Post;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Product;
use Pharaonic\Laravel\Uploader\Models\Upload;

afterEach(function () {
    Relation::morphMap([], false);
});

test('the configured model is used', function () {
    config()->set('pharaonic.files.model', CustomFile::class);
    $product = Product::create(['name' => 'Laptop']);

    $file = $product->file('cover')->set($this->image());
    $file->setMeta(['caption' => 'Front']);

    $this->assertInstanceOf(CustomFile::class, $file);
    $this->assertInstanceOf(CustomFile::class, $product->file('cover')->get());
    $this->assertSame('Front', $product->file('cover')->get()?->caption());
    $this->assertInstanceOf(CustomFile::class, $product->files()->first());
});

test('a file hidden by a global scope still keeps its upload', function () {
    config()->set('pharaonic.files.model', ActiveFile::class);
    $first = Product::create(['name' => 'Laptop', 'cover' => $this->image()]);
    $upload = $first->file('cover')->get()?->upload;
    $this->assertInstanceOf(Upload::class, $upload);

    $second = Product::create(['name' => 'Phone']);
    $second->file('cover')->set($upload);
    $second->file('cover')->disable();

    $first->update(['cover' => $this->image('new.jpg')]);
    $this->assertTrue(Upload::query()->whereKey($upload->getKey())->exists(), 'The inactive file of the second product still uses the upload.');

    $this->expectException(UploadInUseException::class);
    $upload->delete();
});

test('writes see files hidden by a global scope', function () {
    config()->set('pharaonic.files.model', ActiveFile::class);
    $product = Product::create(['name' => 'Laptop', 'cover' => $this->image('a.jpg'), 'gallery' => [$this->image('b.jpg'), $this->image('c.jpg')]]);

    $product->file('cover')->disable();
    $product->file('cover')->set($this->image('d.jpg'));
    $this->assertSame(1, ActiveFile::query()->withoutGlobalScopes()->where('name', 'cover')->count(), 'The hidden cover was replaced, not kept beside the new one.');

    $product->file('gallery')->disable();
    $this->assertSame(2, $product->file('gallery')->count(), 'Inactive files still count.');
    $product->file('gallery')->add($this->image('e.jpg'));
    $product->file('gallery')->enable();
    $this->assertSame([1, 2, 3], $product->file('gallery')->active()->get()->pluck('position')->all());

    $product->delete();
    $this->assertSame(0, ActiveFile::query()->withoutGlobalScopes()->count());
    $this->assertSame(0, Upload::query()->count());
});

test('ignoring file scopes leaves the owner query alone', function () {
    config()->set('pharaonic.files.model', ActiveFile::class);
    $kept = Post::create(['title' => 'Kept', 'image' => $this->image()]);
    Post::create(['title' => 'Other', 'image' => $this->image()]);
    Post::create(['title' => 'Kept', 'image' => $this->image()])->delete();
    $kept->file('image')->disable();

    $posts = Post::query()->where('title', 'Kept')->with('files')->get();

    $this->assertSame([$kept->id], $posts->modelKeys(), 'The where clause and the SoftDeletes scope of the owner still apply.');
    $this->assertCount(1, $posts->first()?->getRelation('files'), 'Only the scopes of the file model are ignored.');
});

test('a model not extending file is refused', function () {
    config()->set('pharaonic.files.model', Product::class);

    $this->expectException(InvalidArgumentException::class);
    Product::create(['name' => 'Laptop'])->file('cover')->get();
});

test('the morph map is respected', function () {
    Relation::morphMap(['product' => Product::class]);
    $product = Product::create(['name' => 'Laptop', 'cover' => $this->image()]);

    $this->assertSame('product', $product->file('cover')->get()?->fileable_type);
    $this->assertTrue($product->file('cover')->get()?->fileable?->is($product));
});

test('a custom table', function () {
    config()->set('pharaonic.files.table', 'attachments');
    (new \CreatePharaonicFilesTable)->up();

    $product = Product::create(['name' => 'Laptop', 'cover' => $this->image()]);

    $this->assertSame(1, \DB::table('attachments')->count());
    $this->assertSame(0, \DB::table('files')->count());
    $this->assertTrue($product->file('cover')->exists());
});
