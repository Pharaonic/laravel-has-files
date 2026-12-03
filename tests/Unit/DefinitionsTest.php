<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Pharaonic\Laravel\Files\Definitions\AbstractFile;
use Pharaonic\Laravel\Files\Definitions\Archive;
use Pharaonic\Laravel\Files\Definitions\Audio;
use Pharaonic\Laravel\Files\Definitions\Document;
use Pharaonic\Laravel\Files\Definitions\File;
use Pharaonic\Laravel\Files\Definitions\Image;
use Pharaonic\Laravel\Files\Definitions\MixedFile;
use Pharaonic\Laravel\Files\Definitions\Video;
use Pharaonic\Laravel\Files\Support\MimeTypes;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Product;
use Pharaonic\Laravel\Files\Tests\TestCase;
use Pharaonic\Laravel\Uploader\Processing\Audio as AudioOptions;
use Pharaonic\Laravel\Uploader\Processing\Image as ImageOptions;
use Pharaonic\Laravel\Uploader\Processing\Video as VideoOptions;

/**
 * The processing a definition passes to the Uploader for a file of its own type.
 */
function processing(TestCase $test, AbstractFile $definition, string $mime): ImageOptions|VideoOptions|AudioOptions|null
{
    $type = $definition->definitionFor($mime);
    $test->assertNotNull($type);
    $processing = $definition->uploadOptions($type)['processing'] ?? null;

    return $processing instanceof ImageOptions || $processing instanceof VideoOptions || $processing instanceof AudioOptions ? $processing : null;
}

test('a fileable is single by default', function () {
    $this->assertSame('cover', File::make('cover')->name());
    $this->assertFalse(File::make('cover')->isMultiple());
    $this->assertTrue(File::make('gallery')->multiple()->isMultiple());
    $this->assertFalse(File::make('gallery')->multiple()->single()->isMultiple());
});

test('type selectors return typed definitions', function () {
    $this->assertInstanceOf(Image::class, File::make('a')->images());
    $this->assertInstanceOf(Video::class, File::make('a')->videos());
    $this->assertInstanceOf(Audio::class, File::make('a')->audios());
    $this->assertInstanceOf(Document::class, File::make('a')->documents());
    $this->assertInstanceOf(Archive::class, File::make('a')->archives());
    $this->assertInstanceOf(MixedFile::class, File::make('a')->mixed());
});

test('common settings survive the type selection in any order', function () {
    $before = File::make('gallery')->multiple()->maxFiles(1)->maxSize(10)->disk('s3')->path('products')
        ->visibility('public')->keepUploads()->appendOnUpdate()->fallback('/none.png')
        ->images();
    $after = File::make('gallery')->images()->multiple()->maxFiles(1)->maxSize(10)->disk('s3')->path('products')
        ->visibility('public')->keepUploads()->appendOnUpdate()->fallback('/none.png');

    foreach ([$before, $after] as $definition) {
        $this->assertInstanceOf(Image::class, $definition);
        $this->assertTrue($definition->isMultiple());
        $this->assertTrue($definition->keepsUploads());
        $this->assertTrue($definition->appendsOnUpdate());
        $this->assertSame('/none.png', $definition->fallbackUrl(new Product));
        $this->assertSame(['disk' => 's3', 'path' => 'products', 'visibility' => 'public'], $definition->uploadOptions($definition));

        try {
            $definition->check([$this->image(), $this->image()], new Collection, new Product);
            $this->fail('The limits were lost.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('gallery.0', $e->errors(), 'maxSize() was kept.');
            $this->assertArrayHasKey('gallery', $e->errors(), 'maxFiles() was kept.');
        }
    }

    $this->assertFalse(File::make('a')->appendOnUpdate()->replaceOnUpdate()->appendsOnUpdate());
});

test('typed definitions offer only their own processing', function () {
    $this->assertFalse(method_exists(Image::class, 'videos'));
    $this->assertFalse(method_exists(Image::class, 'codec'));
    $this->assertFalse(method_exists(Audio::class, 'thumbnail'));
    $this->assertFalse(method_exists(Audio::class, 'resize'));
    $this->assertFalse(method_exists(Video::class, 'sampleRate'));
    $this->assertFalse(method_exists(Document::class, 'thumbnail'));
    $this->assertFalse(method_exists(MixedFile::class, 'mixed'));
});

test('invalid names are rejected', function () {
    foreach (['', '1cover', 'cover-image', 'with space', str_repeat('a', 101)] as $name) {
        try {
            File::make($name);
            $this->fail('['.$name.'] was accepted.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('fileable name', $e->getMessage());
        }
    }
});

test('invalid settings are rejected', function () {
    $this->expectException(InvalidArgumentException::class);
    File::make('a')->maxSize(0);
});

test('max files needs a multiple fileable', function () {
    $this->expectException(InvalidArgumentException::class);
    $this->expectExceptionMessage('maxFiles() needs multiple()');

    File::make('cover')->maxFiles(2)->assertValid();
});

test('accepted mime types are checked', function () {
    $definition = File::make('a')->accepts('application/pdf', 'IMAGE/*');

    $this->assertNotNull($definition->definitionFor('application/pdf'));
    $this->assertNotNull($definition->definitionFor('image/svg+xml'));
    $this->assertNull($definition->definitionFor('text/plain'));

    $this->expectException(InvalidArgumentException::class);
    File::make('a')->accepts('pdf');
});

test('a typed fileable cannot accept another type', function () {
    File::make('manual')->documents()->accepts('application/pdf')->assertValid();
    File::make('photos')->images()->accepts('image/*')->assertValid();
    File::make('clips')->videos()->accepts('video/mp4')->assertValid();

    $this->expectException(InvalidArgumentException::class);
    $this->expectExceptionMessage('cannot accept [application/pdf]');

    File::make('manual')->accepts('application/pdf')->images()->assertValid();
});

test('svg is not an image type', function () {
    $this->assertNull(MimeTypes::typeOf('image/svg+xml'));
    $this->assertNull(File::make('logo')->images()->definitionFor('image/svg+xml'));

    $this->expectException(InvalidArgumentException::class);
    File::make('logo')->images()->accepts('image/svg+xml')->assertValid();
});

test('the type lists do not overlap', function () {
    $this->assertSame('image', MimeTypes::typeOf('image/png'));
    $this->assertSame('video', MimeTypes::typeOf('video/webm'));
    $this->assertSame('audio', MimeTypes::typeOf('audio/mpeg'));
    $this->assertSame('document', MimeTypes::typeOf('application/pdf'));
    $this->assertSame('archive', MimeTypes::typeOf('application/zip'));
    $this->assertNull(MimeTypes::typeOf('application/x-php'));
});

test('no processing is asked for by default', function () {
    $this->assertNull(processing($this, File::make('a'), 'image/png'));
    $this->assertNull(processing($this, File::make('a')->images(), 'image/png'));
    $this->assertNull(processing($this, File::make('a')->videos(), 'video/mp4'));
    $this->assertNull(processing($this, File::make('a')->audios(), 'audio/mpeg'));
    $this->assertNull(processing($this, File::make('a')->images()->preserveOriginal(), 'image/png'));
    $this->assertNull(processing($this, File::make('a')->images()->thumbnail()->withoutThumbnail(), 'image/png'));
    $this->assertNull(processing($this, File::make('a')->videos()->thumbnail(at: 3)->withoutThumbnail(), 'video/mp4'));
    $this->assertNull(processing($this, File::make('a')->videos()->synchronous(), 'video/mp4'));
});

test('image processing builds uploader options', function () {
    $options = processing($this, File::make('gallery')->images()->resize(maxWidth: 1920)->convert('webp')->compress(80)->thumbnail(width: 400), 'image/jpeg');

    $this->assertInstanceOf(ImageOptions::class, $options);
    $this->assertSame(['max_width' => 1920, 'max_height' => null, 'upscale' => false], $options->toArray()['resize']);
    $this->assertSame('webp', $options->toArray()['format']);
    $this->assertSame(80, $options->toArray()['quality']);
    $this->assertSame(['width' => 400, 'height' => null, 'ratio' => true], $options->toArray()['thumbnail']);

    $default = processing($this, File::make('avatar')->images()->thumbnail(), 'image/jpeg');
    $this->assertInstanceOf(ImageOptions::class, $default);
    $this->assertNull($default->toArray()['thumbnail']);

    $cancelled = processing($this, File::make('avatar')->images()->thumbnail()->compress(70)->withoutThumbnail(), 'image/jpeg');
    $this->assertInstanceOf(ImageOptions::class, $cancelled);
    $this->assertFalse($cancelled->toArray()['thumbnail']);
    $this->assertSame(70, $cancelled->toArray()['quality']);
});

test('video and audio processing build uploader options', function () {
    $video = processing($this, File::make('intro')->videos()->thumbnail(at: 3, width: 400)->compress(crf: 23)->codec('h264')->convert('mp4'), 'video/mp4');
    $this->assertInstanceOf(VideoOptions::class, $video);
    $this->assertSame(['at' => 3.0, 'width' => 400], $video->toArray()['thumbnail']);
    $this->assertSame(23, $video->toArray()['crf']);

    $audio = processing($this, File::make('podcast')->audios()->convert('mp3')->bitrate(128)->sampleRate(44100)->channels(2), 'audio/mpeg');
    $this->assertInstanceOf(AudioOptions::class, $audio);
    $this->assertSame('mp3', $audio->toArray()['format']);
});

test('conflicting media settings are rejected when validated', function () {
    $this->expectException(InvalidArgumentException::class);
    $this->expectExceptionMessage('either by CRF or by bitrate');

    File::make('intro')->videos()->compress(23)->bitrate(800)->assertValid();
});

test('out of range processing values are rejected at once', function () {
    $this->expectException(InvalidArgumentException::class);

    File::make('a')->images()->compress(101);
});

test('a mixed fileable dispatches each file to its type', function () {
    $media = File::make('media')->multiple()->maxFiles(15)->mixed()
        ->images(fn (Image $images) => $images->maxFiles(10)->compress(80))
        ->videos(fn (Video $videos) => $videos->maxFiles(3)->compress(crf: 23))
        ->documents(fn (Document $documents) => $documents->accepts('application/pdf'));

    $media->assertValid();

    $this->assertInstanceOf(Image::class, $media->definitionFor('image/jpeg'));
    $this->assertInstanceOf(Video::class, $media->definitionFor('video/mp4'));
    $this->assertInstanceOf(Document::class, $media->definitionFor('application/pdf'));
    $this->assertNull($media->definitionFor('text/plain'), 'The document type accepts PDF only.');
    $this->assertNull($media->definitionFor('audio/mpeg'), 'Audio is not listed.');
    $this->assertInstanceOf(ImageOptions::class, processing($this, $media, 'image/jpeg'));
    $this->assertNull(processing($this, File::make('media')->multiple()->mixed()->images()->videos(), 'image/png'));
});

test('a mixed type can be configured again', function () {
    $media = File::make('media')->multiple()->mixed()->images()->images(fn (Image $images) => $images->thumbnail());

    $this->assertInstanceOf(ImageOptions::class, processing($this, $media, 'image/png'));
});

test('a mixed fileable without types is invalid', function () {
    $this->expectException(InvalidArgumentException::class);
    $this->expectExceptionMessage('at least one type');

    File::make('media')->multiple()->mixed()->assertValid();
});

test('a mixed type cannot change field settings', function () {
    $this->expectException(LogicException::class);
    $this->expectExceptionMessage('applies to the whole [media] field');

    File::make('media')->multiple()->mixed()->images(fn (Image $images) => $images->multiple());
});

test('a mixed type cannot accept another type', function () {
    $this->expectException(InvalidArgumentException::class);

    File::make('media')->multiple()->mixed()->documents(fn (Document $documents) => $documents->accepts('video/mp4'))->assertValid();
});
