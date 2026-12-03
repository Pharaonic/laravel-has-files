<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Tests\Feature;

use Illuminate\Database\Eloquent\Relations\Relation;
use InvalidArgumentException;
use Pharaonic\Laravel\Files\Exceptions\UploadInUseException;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\ActiveFile;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\CustomFile;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Post;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Product;
use Pharaonic\Laravel\Files\Tests\TestCase;
use Pharaonic\Laravel\Uploader\Models\Upload;

class CustomModelTest extends TestCase
{
    protected function tearDown(): void
    {
        Relation::morphMap([], false);

        parent::tearDown();
    }

    public function test_the_configured_model_is_used(): void
    {
        config()->set('pharaonic.files.model', CustomFile::class);
        $product = Product::create(['name' => 'Laptop']);

        $file = $product->file('cover')->set($this->image());
        $file->setMeta(['caption' => 'Front']);

        $this->assertInstanceOf(CustomFile::class, $file);
        $this->assertInstanceOf(CustomFile::class, $product->file('cover')->get());
        $this->assertSame('Front', $product->file('cover')->get()?->caption());
        $this->assertInstanceOf(CustomFile::class, $product->files()->first());
    }

    public function test_a_file_hidden_by_a_global_scope_still_keeps_its_upload(): void
    {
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
    }

    public function test_writes_see_files_hidden_by_a_global_scope(): void
    {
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
    }

    public function test_ignoring_file_scopes_leaves_the_owner_query_alone(): void
    {
        config()->set('pharaonic.files.model', ActiveFile::class);
        $kept = Post::create(['title' => 'Kept', 'image' => $this->image()]);
        Post::create(['title' => 'Other', 'image' => $this->image()]);
        Post::create(['title' => 'Kept', 'image' => $this->image()])->delete();
        $kept->file('image')->disable();

        $posts = Post::query()->where('title', 'Kept')->with('files')->get();

        $this->assertSame([$kept->id], $posts->modelKeys(), 'The where clause and the SoftDeletes scope of the owner still apply.');
        $this->assertCount(1, $posts->first()?->getRelation('files'), 'Only the scopes of the file model are ignored.');
    }

    public function test_a_model_not_extending_file_is_refused(): void
    {
        config()->set('pharaonic.files.model', Product::class);

        $this->expectException(InvalidArgumentException::class);
        Product::create(['name' => 'Laptop'])->file('cover')->get();
    }

    public function test_the_morph_map_is_respected(): void
    {
        Relation::morphMap(['product' => Product::class]);
        $product = Product::create(['name' => 'Laptop', 'cover' => $this->image()]);

        $this->assertSame('product', $product->file('cover')->get()?->fileable_type);
        $this->assertTrue($product->file('cover')->get()?->fileable?->is($product));
    }

    public function test_a_custom_table(): void
    {
        config()->set('pharaonic.files.table', 'attachments');
        (new \CreatePharaonicFilesTable)->up();

        $product = Product::create(['name' => 'Laptop', 'cover' => $this->image()]);

        $this->assertSame(1, \DB::table('attachments')->count());
        $this->assertSame(0, \DB::table('files')->count());
        $this->assertTrue($product->file('cover')->exists());
    }
}
