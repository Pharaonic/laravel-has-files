<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Pharaonic\Laravel\Files\Events\FileActivated;
use Pharaonic\Laravel\Files\Events\FileAttached;
use Pharaonic\Laravel\Files\Events\FileDeactivated;
use Pharaonic\Laravel\Files\Events\FileDetached;
use Pharaonic\Laravel\Files\Events\FilesReordered;
use Pharaonic\Laravel\Files\Exceptions\UploadInUseException;
use Pharaonic\Laravel\Files\Models\File;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Post;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Product;
use Pharaonic\Laravel\Files\Tests\TestCase;
use Pharaonic\Laravel\Uploader\Models\Upload;

test('create attaches the assigned files', function () {
    $product = Product::create([
        'name' => 'Laptop',
        'cover' => $this->image('cover.jpg'),
        'gallery' => [$this->image('a.jpg'), $this->image('b.jpg')],
    ]);

    $this->assertTrue($product->exists);
    $this->assertSame('cover.jpg', $product->file('cover')->get()?->upload?->name);
    $this->assertSame(2, $product->file('gallery')->count());
    $this->assertEqualsCanonicalizing(['id', 'name', 'updated_at', 'created_at'], array_keys($product->getAttributes()));
});

test('update replaces and omitted keys stay', function () {
    $product = Product::create(['name' => 'Laptop', 'cover' => $this->image('old.jpg'), 'gallery' => [$this->image('a.jpg')]]);

    $product->update(['cover' => $this->image('new.jpg')]);

    $this->assertSame('new.jpg', $product->file('cover')->get()?->upload?->name);
    $this->assertSame(1, $product->file('gallery')->count(), 'An omitted fileable is unchanged.');

    $product->update(['gallery' => [$this->image('b.jpg'), $this->image('c.jpg')]]);
    $this->assertSame(['b.jpg', 'c.jpg'], $product->file('gallery')->get()->map(fn (File $file) => $file->upload?->name)->all());
});

test('a file only update saves without dirty columns', function () {
    $product = Product::create(['name' => 'Laptop']);
    $updatedAt = (string) $product->updated_at;
    Carbon::setTestNow(Carbon::now()->addMinute());

    $product->cover = $this->image();
    $this->assertTrue($product->save());

    $this->assertTrue($product->file('cover')->exists());
    $this->assertSame($updatedAt, (string) $product->fresh()?->updated_at, 'No column changed, so the row is not updated.');
    $this->assertArrayNotHasKey('cover', $product->getAttributes());
});

test('null and empty arrays clear', function () {
    $product = Product::create(['name' => 'Laptop', 'cover' => $this->image(), 'gallery' => [$this->image()], 'album' => [$this->image()]]);

    $product->update(['cover' => null, 'gallery' => []]);
    $this->assertFalse($product->file('cover')->exists());
    $this->assertFalse($product->file('gallery')->exists());

    $product->update(['album' => null]);
    $this->assertFalse($product->file('album')->exists(), 'null clears even in append mode.');
});

test('append on update', function () {
    $product = Product::create(['name' => 'Laptop', 'album' => [$this->image('a.jpg')]]);

    $product->update(['album' => [$this->image('b.jpg')]]);

    $this->assertSame(['a.jpg', 'b.jpg'], $product->file('album')->get()->map(fn (File $file) => $file->upload?->name)->all());

    $product->file('album')->set([$this->image('c.jpg')]);
    $this->assertSame(1, $product->file('album')->count(), 'set() replaces in append mode too.');
});

test('wrong shapes are rejected before the model is written', function () {
    foreach ([['cover', [$this->image()]], ['cover', []], ['gallery', $this->image()], ['gallery', ['a' => $this->image()]], ['gallery', ['path.jpg']], ['cover', 'path.jpg'], ['cover', 12]] as [$name, $value]) {
        $product = new Product(['name' => 'Laptop']);
        $product->{$name} = $value;

        try {
            $product->save();
            $this->fail('['.$name.'] accepted an invalid value.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('['.$name.']', $e->getMessage());
        }
    }

    $this->assertSame(0, Product::query()->count());
});

test('invalid files stop the save before the model is written', function () {
    try {
        Product::create(['name' => 'Laptop', 'cover' => $this->text()]);
        $this->fail('A text file was accepted as an image.');
    } catch (ValidationException $e) {
        $this->assertArrayHasKey('cover', $e->errors());
    }

    $this->assertSame(0, Product::query()->count());
    $this->assertSame(0, Upload::query()->count());
});

test('reading shows the saved state only', function () {
    $product = Product::create(['name' => 'Laptop']);
    $product->cover = $this->image();

    $this->assertFalse($product->file('cover')->exists());
    $this->assertSame(0, File::query()->count());
});

test('fillable and guarded apply', function () {
    $post = Post::create(['title' => 'Hello', 'image' => $this->image(), 'secret' => $this->text()]);

    $this->assertTrue($post->file('image')->exists());
    $this->assertFalse($post->file('secret')->exists(), 'A fileable missing from $fillable is not mass assigned.');

    $post->forceFill(['secret' => $this->text()])->save();
    $this->assertTrue($post->file('secret')->exists());

    $product = Product::create(['name' => 'Laptop', 'intro' => $this->mp4Header()]);
    $this->assertFalse($product->file('intro')->exists(), 'A fileable missing from $fillable is not mass assigned.');
});

test('first or create and update or create', function () {
    $product = Product::firstOrCreate(['name' => 'Laptop'], ['cover' => $this->image()]);
    $this->assertTrue($product->file('cover')->exists());

    $same = Product::firstOrCreate(['name' => 'Laptop'], ['cover' => $this->image()]);
    $this->assertSame($product->id, $same->id);
    $this->assertSame(1, File::query()->count(), 'firstOrCreate() leaves an existing model alone.');

    $updated = Product::updateOrCreate(['name' => 'Laptop'], ['gallery' => [$this->image()]]);
    $this->assertSame($product->id, $updated->id);
    $this->assertSame(1, $updated->file('gallery')->count());
});

test('a failed save rolls back and can be retried', function () {
    $product = new Product(['name' => 'Laptop', 'cover' => $this->image(), 'gallery' => [$this->pdf()]]);

    try {
        $product->save();
        $this->fail('The invalid gallery was accepted.');
    } catch (ValidationException $e) {
        $this->assertArrayHasKey('gallery.0', $e->errors());
    }

    $this->assertFalse($product->exists);
    $this->assertNull($product->getKey());
    $this->assertSame(0, Product::query()->count(), 'The insert rolled back.');
    $this->assertSame(0, Upload::query()->count());

    $product->gallery = [$this->image()];
    $this->assertTrue($product->save());
    $this->assertSame(1, Product::query()->count());
    $this->assertTrue($product->file('cover')->exists(), 'The cover stayed assigned after the failure.');
    $this->assertSame(1, $product->file('gallery')->count());
});

test('a failure after storing deletes the stored files', function () {
    $product = Product::create(['name' => 'Laptop', 'cover' => $this->image()]);
    $existing = (string) $product->file('cover')->get()?->upload?->path;

    $image = $this->image('new.jpg');

    try {
        DB::transaction(function () use ($product, $image) {
            $product->file('cover')->set($image);

            throw new RuntimeException('Later failure');
        });
    } catch (RuntimeException $e) {
        $this->assertSame('Later failure', $e->getMessage());
    }

    $this->assertSame(1, Upload::query()->count());
    $this->assertSame($existing, $product->file('cover')->get()?->upload?->path, 'The old file is kept.');
    $this->assertCount(1, Storage::disk('local')->allFiles());
});

test('a failure in the middle of a batch deletes the files already stored', function () {
    $product = Product::create(['name' => 'Laptop']);
    Upload::creating(function (Upload $upload) {
        if ($upload->name === 'bad.jpg') {
            throw new RuntimeException('Storage failure');
        }
    });

    $images = [$this->image('good.jpg'), $this->image('bad.jpg')];

    try {
        $product->file('gallery')->addMany($images);
        $this->fail('The failing upload was accepted.');
    } catch (RuntimeException $e) {
        $this->assertSame('Storage failure', $e->getMessage());
    }

    $this->assertSame(0, Upload::query()->count());
    $this->assertSame(0, File::query()->count());
    $this->assertSame([], Storage::disk('local')->allFiles(), 'The stored good.jpg is deleted on rollback.');
});

test('assigning the current upload again keeps it owned', function () {
    $product = Product::create(['name' => 'Laptop', 'cover' => $this->image('a.jpg')]);
    $upload = $product->file('cover')->get()?->upload;
    $this->assertInstanceOf(Upload::class, $upload);

    $product->update(['cover' => $upload]);
    $this->assertTrue((bool) $product->file('cover')->get()?->owns_upload);
    $this->assertTrue(Upload::query()->whereKey($upload->getKey())->exists());

    $product->update(['cover' => $this->image('b.jpg')]);
    $this->assertFalse(Upload::query()->whereKey($upload->getKey())->exists(), 'The upload is cleaned up once it is really replaced.');
});

test('a cancelled save keeps the assigned files', function () {
    Product::saving(fn (Product $product) => $product->name === 'Cancel' ? false : null);

    $product = new Product(['name' => 'Cancel', 'cover' => $this->image()]);

    $this->assertFalse($product->save());
    $this->assertFalse($product->exists);

    $product->name = 'Laptop';
    $this->assertTrue($product->save());
    $this->assertTrue($product->file('cover')->exists());
});

test('assigned files are not replicated', function () {
    $product = Product::create(['name' => 'Laptop', 'gallery' => [$this->image()]]);
    $product->load('files');
    $this->assertArrayNotHasKey('upload', $product->toArray()['files'][0]);

    $product->cover = $this->image();

    $replica = $product->replicate();
    $this->assertFalse($replica->relationLoaded('files'));
    $replica->save();

    $this->assertFalse($replica->file('cover')->exists());
    $this->assertFalse($replica->file('gallery')->exists());
});

test('hard delete detaches every file', function () {
    $product = Product::create(['name' => 'Laptop', 'cover' => $this->image(), 'gallery' => [$this->image()]]);
    $reused = upload($this->image());
    $product->file('gallery')->add($reused);

    File::query()->forceCreate([
        'fileable_type' => $product->getMorphClass(),
        'fileable_id' => $product->id,
        'upload_id' => upload($this->text())->id,
        'name' => 'removed_definition',
        'position' => 1,
    ]);

    $product->delete();

    $this->assertSame(0, File::query()->count());
    $this->assertSame(['id' => $reused->id], Upload::query()->select('id')->get()->map->only('id')->first() ?? [], 'Only the uploads Has Files created are deleted.');
    $this->assertSame(2, Upload::query()->count(), 'The reused upload and the upload of an unknown row are kept.');
});

test('soft delete keeps the files and force delete detaches them', function () {
    $post = Post::create(['title' => 'Hello', 'image' => $this->image()]);

    $post->delete();
    $this->assertSame(1, File::query()->count());
    $this->assertSame(1, Upload::query()->count());

    $post->restore();
    $this->assertTrue($post->file('image')->exists());

    $post->forceDelete();
    $this->assertSame(0, File::query()->count());
    $this->assertSame(0, Upload::query()->count());
});

test('soft delete detaches the files when configured', function () {
    config()->set('pharaonic.files.cleanup_on_soft_delete', true);
    $post = Post::create(['title' => 'Hello', 'image' => $this->image()]);

    $post->delete();

    $this->assertTrue($post->trashed());
    $this->assertSame(0, File::query()->count());
    $this->assertSame(0, Upload::query()->count());

    $post->restore();
    $this->assertFalse($post->file('image')->exists(), 'Restoring does not bring detached files back.');
});

test('the deprecated soft delete key still detaches the files', function () {
    config()->set('pharaonic.files.detach_on_soft_delete', true);
    $post = Post::create(['title' => 'Hello', 'image' => $this->image()]);

    $post->delete();

    $this->assertTrue($post->trashed());
    $this->assertSame(0, File::query()->count());
});

test('force delete keeps the files when cleanup is off', function () {
    config()->set('pharaonic.files.cleanup_on_force_delete', false);
    $post = Post::create(['title' => 'Hello', 'image' => $this->image()]);
    $product = Product::create(['name' => 'Laptop', 'cover' => $this->image()]);

    $post->forceDelete();
    $product->delete();

    $this->assertSame(2, File::query()->count(), 'Neither a force delete nor a plain delete detaches the files.');
    $this->assertSame(2, Upload::query()->count());
});

test('soft delete cleanup does not depend on force delete cleanup', function () {
    config()->set('pharaonic.files.cleanup_on_soft_delete', true);
    config()->set('pharaonic.files.cleanup_on_force_delete', false);
    $post = Post::create(['title' => 'Hello', 'image' => $this->image()]);

    $post->delete();

    $this->assertSame(0, File::query()->count());
});

test('replaced uploads are deleted by default', function () {
    $product = Product::create(['name' => 'Laptop', 'cover' => $this->image('a.jpg'), 'gallery' => [$this->image('b.jpg')]]);

    $product->update(['cover' => $this->image('c.jpg'), 'gallery' => [$this->image('d.jpg')]]);
    $product->file('cover')->set($this->image('e.jpg'));

    $this->assertSame(['d.jpg', 'e.jpg'], Upload::query()->orderBy('name')->pluck('name')->all());
});

test('replaced uploads are kept when configured', function () {
    config()->set('pharaonic.files.keep_replaced_uploads', true);
    $product = Product::create(['name' => 'Laptop', 'cover' => $this->image('a.jpg'), 'gallery' => [$this->image('b.jpg')]]);
    $old = $product->file('cover')->get()?->upload;

    $product->update(['cover' => $this->image('c.jpg'), 'gallery' => [$this->image('d.jpg')]]);

    $this->assertSame(['a.jpg', 'b.jpg', 'c.jpg', 'd.jpg'], Upload::query()->orderBy('name')->pluck('name')->all());
    $this->assertSame(2, File::query()->count(), 'The replaced files are unlinked from the model.');
    $this->assertNotNull($old);
    Storage::disk('local')->assertExists((string) $old->path);

    $product->file('cover')->remove();
    $this->assertSame(3, Upload::query()->count(), 'Removing a file still deletes its upload.');
});

test('a fileable overrides the replaced uploads config', function () {
    $post = Post::create(['title' => 'Hello', 'image' => $this->image('a.jpg')]);
    $product = Product::create(['name' => 'Laptop', 'cover' => $this->image('b.jpg')]);

    $post->update(['image' => $this->image('c.jpg')]);
    $product->update(['cover' => $this->image('d.jpg')]);
    $this->assertSame(['a.jpg', 'c.jpg', 'd.jpg'], Upload::query()->orderBy('name')->pluck('name')->all(), 'The post image keeps replaced uploads; the cover follows the config.');

    config()->set('pharaonic.files.keep_replaced_uploads', true);
    $product->update(['cover' => $this->image('e.jpg')]);
    $this->assertSame(['a.jpg', 'c.jpg', 'd.jpg', 'e.jpg'], Upload::query()->orderBy('name')->pluck('name')->all());
});

test('keep uploads on owner deletion', function () {
    $post = Post::create(['title' => 'Hello', 'files_list' => [$this->text()]]);
    $post->forceDelete();

    $this->assertSame(1, Upload::query()->count());
});

test('an upload in use cannot be deleted', function () {
    $product = Product::create(['name' => 'Laptop', 'cover' => $this->image()]);
    $upload = $product->file('cover')->get()?->upload;
    $this->assertInstanceOf(Upload::class, $upload);

    try {
        $upload->delete();
        $this->fail('The upload was deleted.');
    } catch (UploadInUseException $e) {
        $this->assertStringContainsString('remove the files', $e->getMessage());
    }

    $this->assertTrue($product->file('cover')->exists());
});

test('events fire after commit only', function () {
    Event::fake([FileAttached::class, FileDetached::class, FileActivated::class, FileDeactivated::class, FilesReordered::class]);
    $product = Product::create(['name' => 'Laptop']);

    DB::transaction(function () use ($product) {
        $product->file('gallery')->addMany([$this->image(), $this->image()]);
        Event::assertNotDispatched(FileAttached::class);
    });
    Event::assertDispatchedTimes(FileAttached::class, 2);

    $product->file('gallery')->first()?->disable();
    Event::assertDispatchedTimes(FileDeactivated::class, 1);
    $product->file('gallery')->first()?->disable();
    Event::assertDispatchedTimes(FileDeactivated::class, 1);
    $product->file('gallery')->enable();
    Event::assertDispatchedTimes(FileActivated::class, 1);

    $product->file('gallery')->reorder(array_reverse($product->file('gallery')->get()->modelKeys()));
    Event::assertDispatched(FilesReordered::class, fn (FilesReordered $event) => $event->name === 'gallery' && $event->owner->is($product));

    try {
        DB::transaction(function () use ($product) {
            $product->file('gallery')->clear();

            throw new RuntimeException('Rolled back');
        });
    } catch (RuntimeException $e) {
    }

    Event::assertNotDispatched(FileDetached::class);
    $this->assertSame(2, $product->file('gallery')->count());
});

test('eager loading avoids queries', function () {
    $products = collect([1, 2, 3])->map(fn ($i) => Product::create(['name' => 'P'.$i, 'cover' => $this->image(), 'gallery' => [$this->image(), $this->image()]]));
    $this->assertCount(3, $products);

    $loaded = Product::with('files.upload.thumbnail')->get();

    DB::enableQueryLog();

    foreach ($loaded as $product) {
        $product->file('cover')->url;
        $product->file('gallery')->get()->each(fn (File $file) => $file->url);
        $this->assertSame(2, $product->file('gallery')->count());
    }

    $this->assertSame([], DB::getQueryLog());
});

test('eager loading the files relation loads uploads and thumbnails', function () {
    foreach ([1, 2, 3] as $i) {
        Product::create(['name' => 'P'.$i, 'cover' => $this->image(), 'gallery' => [$this->image(), $this->image()]]);
    }

    DB::enableQueryLog();
    $loaded = Product::with('files')->get();
    $this->assertCount(4, DB::getQueryLog(), 'Products, files, uploads and thumbnails.');

    DB::flushQueryLog();

    foreach ($loaded as $product) {
        $product->file('cover')->url;
        $product->file('gallery')->get()->each(fn (File $file) => $file->thumbnail);
    }

    $this->assertSame([], DB::getQueryLog());
});

test('writes invalidate the loaded relation', function () {
    $product = Product::create(['name' => 'Laptop', 'gallery' => [$this->image()]]);
    $product->load('files');

    $product->file('gallery')->add($this->image());

    $this->assertFalse($product->relationLoaded('files'));
    $this->assertSame(2, $product->file('gallery')->count());
});

test('query scopes', function () {
    $with = Product::create(['name' => 'With', 'cover' => $this->image()]);
    $inactive = Product::create(['name' => 'Inactive', 'cover' => $this->image()]);
    $inactive->file('cover')->disable();
    Product::create(['name' => 'Without']);

    $this->assertSame(['With', 'Inactive'], Product::whereHasFile('cover')->pluck('name')->all());
    $this->assertSame(['With'], Product::whereHasFile('cover', true)->pluck('name')->all());
    $this->assertSame(['Without'], Product::whereDoesntHaveFile('cover')->pluck('name')->all());
    $this->assertSame($with->id, Product::whereHasFile('cover', true)->first()?->id);
});

test('another connection is refused before writing', function () {
    config()->set('database.connections.other', TestCase::connection());
    config()->set('pharaonic.files.connection', 'other');

    $product = Product::create(['name' => 'Laptop']);

    try {
        $product->file('cover')->set($this->image());
        $this->fail('A write across connections was accepted.');
    } catch (LogicException $e) {
        $this->assertStringContainsString('needs both on one connection', $e->getMessage());
    }

    $this->assertSame(0, Upload::query()->count());
});

test('quiet and query writes bypass the lifecycle', function () {
    $product = Product::create(['name' => 'Laptop', 'cover' => $this->image()]);

    Product::query()->whereKey($product->id)->delete();

    $this->assertSame(1, File::query()->count(), 'Query deletes do not run the model lifecycle.');
});
