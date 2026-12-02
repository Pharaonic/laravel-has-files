<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Tests\Feature;

use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Pharaonic\Laravel\Files\Definitions\File as Definition;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Product;
use Pharaonic\Laravel\Files\Tests\TestCase;
use Pharaonic\Laravel\Uploader\Exceptions\ProcessingUnavailableException;
use Pharaonic\Laravel\Uploader\Jobs\ProcessUpload;
use Pharaonic\Laravel\Uploader\Models\Upload;

class ProcessingTest extends TestCase
{
    protected function tearDown(): void
    {
        Product::$extra = [];

        parent::tearDown();
    }

    public function test_nothing_is_processed_unless_asked(): void
    {
        $product = Product::create(['name' => 'Laptop']);

        $cover = $product->file('cover')->set($this->image('a.png'));
        $product->file('gallery')->add($this->image('b.jpg'));
        $product->file('media')->add($this->image('c.jpg'));
        $product->file('attachments')->add($this->image('d.jpg'));

        $this->assertSame(4, Upload::query()->count(), 'No thumbnail upload was made.');
        $this->assertNull($cover->thumbnail);
        $this->assertSame([null], Upload::query()->distinct()->pluck('status')->all());
        $this->assertSame('png', $cover->extension, 'The image is stored as it is.');
    }

    public function test_a_thumbnail_is_made_when_asked(): void
    {
        Product::$extra = [
            Definition::make('avatar')->images()->thumbnail(),
            Definition::make('photos')->images()->multiple()->thumbnail(width: 120),
            Definition::make('media_thumbs')->multiple()->mixed()->images(fn ($images) => $images->thumbnail(width: 50))->documents(),
        ];
        $product = Product::create(['name' => 'Laptop']);

        $avatar = $product->file('avatar')->set($this->image('a.jpg', 800, 600));
        $this->assertNotNull($avatar->thumbnail);
        $this->assertSame(400, $this->width((string) $avatar->upload?->thumbnail?->path), 'The Uploader config size is used.');

        $photo = $product->file('photos')->add($this->image('b.jpg', 800, 600));
        $this->assertSame(120, $this->width((string) $photo->upload?->thumbnail?->path));

        $pdf = $product->file('media_thumbs')->add($this->pdf());
        $this->assertNull($pdf->thumbnail, 'Only the image type asked for thumbnails.');
        $this->assertNotNull($product->file('media_thumbs')->add($this->image())->thumbnail);
    }

    private function width(string $path): int
    {
        $size = getimagesizefromstring((string) Storage::disk('local')->get($path));

        return $size === false ? 0 : $size[0];
    }

    public function test_image_processing_runs_while_uploading(): void
    {
        Product::$extra = [Definition::make('banner')->images()->resize(maxWidth: 200)->convert('png')->preserveOriginal()];
        $product = Product::create(['name' => 'Laptop']);

        $banner = $product->file('banner')->set($this->image('wide.jpg', 1000, 500));

        $this->assertSame('png', $banner->extension);
        $this->assertSame(Upload::STATUS_COMPLETED, $banner->upload?->status);
        $this->assertSame(['width' => 200, 'height' => 100], $banner->upload?->metadata);
        $this->assertNotNull($banner->upload?->original);
    }

    public function test_a_reused_upload_is_not_processed_again(): void
    {
        Product::$extra = [Definition::make('banner')->images()->resize(maxWidth: 200)->thumbnail()];
        $upload = upload($this->image('wide.jpg', 1000, 500));
        $product = Product::create(['name' => 'Laptop']);

        $banner = $product->file('banner')->set($upload);

        $this->assertSame($upload->id, $banner->upload_id);
        $this->assertNull($upload->fresh()?->status);
        $this->assertNull($banner->thumbnail);
        $this->assertSame(1, Upload::query()->count());
    }

    public function test_media_processing_without_ffmpeg_fails_before_storing(): void
    {
        config()->set('pharaonic.uploader.ffmpeg.binary', '/nonexistent/ffmpeg');
        config()->set('pharaonic.uploader.ffmpeg.ffprobe', '/nonexistent/ffprobe');
        $this->app->forgetInstance(\Pharaonic\Laravel\Uploader\Processing\Ffmpeg::class);
        Product::$extra = [Definition::make('clip')->videos()->compress(crf: 28)];
        $product = Product::create(['name' => 'Laptop']);

        try {
            $product->file('clip')->set($this->mp4Header());
            $this->fail('Processing was skipped silently.');
        } catch (ProcessingUnavailableException $e) {
            $this->assertSame(0, Upload::query()->count());
        }

        $this->assertTrue($product->file('intro')->set($this->mp4Header())->exists, 'Plain uploads need no FFmpeg.');
    }

    public function test_video_processing_is_queued_after_commit(): void
    {
        Bus::fake([ProcessUpload::class]);
        Product::$extra = [Definition::make('clip')->videos()->compress(crf: 30)];
        $product = Product::create(['name' => 'Laptop']);

        $clip = $product->file('clip')->set($this->media('clip.mp4', ['-c:v', 'libx264', '-c:a', 'aac', '-shortest']));

        $this->assertSame(Upload::STATUS_PENDING, $clip->upload?->status);
        Bus::assertDispatched(ProcessUpload::class);
    }

    public function test_synchronous_video_and_audio_processing(): void
    {
        Product::$extra = [
            Definition::make('clip')->videos()->thumbnail(at: 1, width: 160)->compress(crf: 32)->synchronous(),
            Definition::make('sound')->audios()->convert('mp3')->bitrate(64)->synchronous(),
        ];
        $product = Product::create(['name' => 'Laptop']);

        $clip = $product->file('clip')->set($this->media('clip.mp4', ['-c:v', 'libx264', '-c:a', 'aac', '-shortest']));
        $this->assertSame(Upload::STATUS_COMPLETED, $clip->upload?->fresh()?->status);
        $this->assertNotNull($clip->fresh()?->thumbnail);

        $sound = $product->file('sound')->set($this->media('sound.wav', [], false, true));
        $this->assertSame('mp3', $sound->upload?->fresh()?->extension);
    }

    public function test_an_audio_fileable_does_not_take_videos(): void
    {
        $product = Product::create(['name' => 'Laptop']);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $product->file('podcasts')->add($this->mp4Header());
    }
}
