<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Pharaonic\Laravel\Files\Definitions\Document;
use Pharaonic\Laravel\Files\Definitions\File;
use Pharaonic\Laravel\Files\Definitions\Image;
use Pharaonic\Laravel\Files\Definitions\Video;
use Pharaonic\Laravel\Files\Events\FileAttached;
use Pharaonic\Laravel\Files\Models\File as Attachment;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Product;
use Pharaonic\Laravel\Files\Tests\TestCase;
use Pharaonic\Laravel\Uploader\Models\Upload;

/**
 * The examples of docs/sections, run as they are written.
 */
class DocsExamplesTest extends TestCase
{
    protected function tearDown(): void
    {
        Product::$extra = [];

        parent::tearDown();
    }

    public function test_basic_usage(): void
    {
        $product = Product::create(['name' => 'Laptop', 'cover' => $this->image(), 'gallery' => [$this->image(), $this->image(), $this->image()]]);
        $product->update(['cover' => $this->image()]);

        $this->assertIsString($product->file('cover')->url);
        $this->assertTrue($product->file('cover')->exists());
        $this->assertInstanceOf(Attachment::class, $product->file('cover')->get());
        $this->assertSame(3, $product->file('gallery')->count());
        $this->assertIsString($product->file('gallery')->first()?->url);
        $this->assertSame($product->file('gallery')->get()->modelKeys(), $product->file('gallery')->get()->modelKeys());

        $product->file('gallery')->add($this->image());
        $id = $product->file('gallery')->last()?->id ?? 0;
        $product->file('gallery')->findOrFail($id)->disable();
        $product->file('cover')->remove();

        $this->assertSame(3, $product->file('gallery')->active()->count());
        $this->assertFalse($product->file('cover')->exists());
    }

    public function test_definition_examples_are_valid(): void
    {
        $definitions = [
            File::make('cover')->images(),
            File::make('intro')->videos(),
            File::make('podcasts')->audios()->multiple(),
            File::make('manual')->documents()->accepts('application/pdf'),
            File::make('archives')->archives()->multiple(),
            File::make('attachments')->multiple(),
            File::make('gallery')->images()->multiple()->maxFiles(20)->maxSize(5 * 1024 * 1024)->disk('s3')->path('products')->visibility('public'),
            File::make('media')->multiple()->maxFiles(15)->mixed()
                ->images(fn (Image $images) => $images->maxFiles(10)->compress(80))
                ->videos(fn (Video $videos) => $videos->maxFiles(3)->compress(crf: 23))
                ->documents(fn (Document $documents) => $documents->accepts('application/pdf')),
            File::make('intro')->videos()->thumbnail(at: 3, width: 400)->compress(crf: 23)->codec('h264')->convert('mp4'),
            File::make('media')->multiple()->maxFiles(15)->mixed()
                ->images(fn (Image $images) => $images->maxFiles(10)->thumbnail())
                ->videos(fn (Video $videos) => $videos->maxFiles(3)->thumbnail(at: 2)->compress(crf: 26))
                ->documents(fn (Document $documents) => $documents->accepts('application/pdf')),
        ];

        foreach ($definitions as $definition) {
            $definition->assertValid();
        }

        $this->addToAssertionCount(count($definitions));
    }

    public function test_the_gallery_processing_example(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD has no WebP support.');
        }

        Product::$extra = [
            File::make('photos')->images()->multiple()->maxFiles(20)
                ->resize(maxWidth: 1920)->convert('webp')->compress(80)->thumbnail(width: 400),
        ];
        $product = Product::create(['name' => 'Laptop']);

        $photo = $product->file('photos')->add($this->image('wide.jpg', 2400, 1200));

        $this->assertSame('webp', $photo->extension);
        $this->assertSame(['width' => 1920, 'height' => 960], $photo->upload?->metadata);
        $this->assertNotNull($photo->thumbnail);
    }

    public function test_the_fallback_example(): void
    {
        Product::$extra = [File::make('avatar')->images()->fallback(fn (Product $product) => 'https://ui-avatars.com/api/?name='.urlencode($product->name))];

        $this->assertSame('https://ui-avatars.com/api/?name=Raggi+Group', Product::create(['name' => 'Raggi Group'])->file('avatar')->url);
    }

    public function test_the_reuse_examples(): void
    {
        Product::$extra = [
            File::make('library')->images()->multiple()
                ->authorizeReuse(fn (Upload $upload, Product $product) => $upload->created_at !== null && $upload->created_at->isAfter(now()->subDay())),
        ];
        $product = Product::create(['name' => 'Laptop']);

        $upload = Upload::query()->findOrFail(upload($this->image())->id);
        $product->file('library')->add($upload);
        $product->file('cover')->set($upload);
        $product->file('cover')->setMeta(['alt' => 'Front view']);

        $product->file('cover')->remove();
        $this->assertNotNull(Upload::query()->find($upload->id), 'The library keeps its upload.');
        $this->assertSame(1, $product->file('library')->count());
    }

    public function test_the_api_resource_examples(): void
    {
        $product = Product::create(['name' => 'Laptop', 'cover' => $this->image(), 'gallery' => [$this->image(), $this->image()]]);
        $product->file('gallery')->first()?->setMeta(['alt' => 'Front']);
        $product->file('gallery')->last()?->disable();

        $public = [
            'id' => $product->id,
            'name' => $product->name,
            'cover' => $product->file('cover')->url,
            'gallery' => $product->file('gallery')->active()->get()->map(fn ($image) => [
                'url' => $image->url,
                'thumbnail' => $image->thumbnail,
                'alt' => $image->meta->alt ?? null,
            ])->all(),
        ];

        $admin = $product->file('gallery')->get()->map(fn ($image) => [
            'id' => $image->id,
            'position' => $image->position,
            'is_active' => $image->is_active,
            'meta' => $image->meta,
            'size' => $image->size,
            'status' => $image->upload->status ?? null,
        ])->all();

        $this->assertCount(1, $public['gallery']);
        $this->assertSame('Front', $public['gallery'][0]['alt']);
        $this->assertSame([1, 2], array_column($admin, 'position'));
        $this->assertSame([true, false], array_column($admin, 'is_active'));
        $this->assertStringNotContainsString('/', json_encode(array_column($admin, 'meta')) ?: '');
    }

    public function test_the_reorder_and_toggle_example(): void
    {
        $product = Product::create(['name' => 'Laptop', 'gallery' => [$this->image('a.jpg'), $this->image('b.jpg')]]);
        $order = array_reverse(array_map('strval', $product->file('gallery')->get()->modelKeys()));

        $product->file('gallery')->reorder($order);
        $product->file('gallery')->findOrFail((int) $order[0])->toggle();

        $this->assertSame('b.jpg', $product->file('gallery')->first()?->upload?->name);
        $this->assertSame('a.jpg', $product->file('gallery')->active()->first()?->upload?->name, 'The primary image is the first active one.');
    }

    public function test_the_mixed_media_loop(): void
    {
        $product = Product::create(['name' => 'Lesson', 'media' => [$this->image(), $this->pdf()]]);
        $rendered = [];

        foreach ($product->file('media')->active() as $item) {
            $rendered[] = $item->type === 'image' ? 'img' : ($item->type === 'video' ? 'video' : 'link');
        }

        $this->assertSame(['img', 'link'], $rendered);
    }

    public function test_events_scopes_and_eager_loading(): void
    {
        Log::spy();
        Event::listen(FileAttached::class, function (FileAttached $event) {
            Log::info('File attached', ['fileable' => $event->file->name, 'file' => $event->file->id]);
        });

        DB::transaction(function () {
            $product = Product::create(['name' => 'Laptop']);
            $product->update(['name' => 'Laptop Pro']);
            $product->file('gallery')->addMany([$this->image(), $this->image()]);
        });

        Log::shouldHaveReceived('info')->twice();
        $this->assertSame(1, Product::whereHasFile('gallery', true)->count());
        $this->assertSame(1, Product::whereDoesntHaveFile('cover')->count());

        foreach (Product::with('files')->get() as $product) {
            $this->assertSame(2, $product->file('gallery')->active()->count());
        }

        Storage::disk('local')->assertExists((string) Product::query()->firstOrFail()->file('gallery')->first()?->upload?->path);
    }
}
