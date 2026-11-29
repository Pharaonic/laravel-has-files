## Processing

Files are stored exactly as they are uploaded. Choosing a type only restricts the accepted files; it never processes them. Processing happens only when a definition asks for it, and the [Uploader](https://pharaonic.dev/packages/laravel/uploader) does the work while the file uploads.

```php
File::make('avatar')->images();                                  // stored as uploaded, no thumbnail
File::make('avatar')->images()->thumbnail();                     // thumbnail of the Uploader's configured size
File::make('gallery')->images()->multiple()->thumbnail(width: 400);
```

### Images

| Method | Description |
| --- | --- |
| `thumbnail(?int $width = null, ?int $height = null, bool $ratio = true)` | Make a thumbnail; without a size, the Uploader's `thumbnail` config size (400 pixels wide by default) |
| `withoutThumbnail()` | Cancel an earlier `thumbnail()`, keeping the other processing |
| `resize(?int $maxWidth = null, ?int $maxHeight = null, bool $upscale = false)` | Fit into a maximum size, keeping the ratio; never enlarged unless `$upscale` |
| `compress(int $quality)` | Re-encode at a quality from 1 to 100 (JPEG, WebP and AVIF) |
| `convert(string $format)` | Store as `jpg`, `png`, `gif`, `webp` or `avif` |
| `preserveOriginal(bool $preserve = true)` | Keep the original upload, reachable through `$file->upload->original` |

```php title="app/Models/Product.php"
File::make('gallery')->images()->multiple()->maxFiles(20)
    ->resize(maxWidth: 1920)->convert('webp')->compress(80)->thumbnail(width: 400),
```

Image processing runs while the file uploads, through Intervention Image. EXIF orientation is applied to JPEG photos, transparency turns white when converting to JPEG, and animated GIF or WebP files are stored unchanged with the `skipped` status. The output size depends on the image and the format, so `compress()` never promises a file size.

### Videos

| Method | Description |
| --- | --- |
| `thumbnail(?float $at = null, ?int $width = null)` | A thumbnail from the frame at `$at` seconds; past the end, a frame near the end is used |
| `withoutThumbnail()` | Cancel an earlier `thumbnail()` |
| `resize(?int $maxWidth = null, ?int $maxHeight = null)` | Fit into a maximum size, keeping the ratio |
| `compress(int $crf)` | Constant rate factor: lower is better quality |
| `bitrate(int $kilobits)` | A target bitrate, instead of `compress()` |
| `codec(string $codec)` | `h264`, `h265`, `vp9` or `av1` |
| `convert(string $format)` | `mp4`, `mov`, `mkv` or `webm`, matching the codec |
| `frameRate(float $fps)` | 1 to 240 frames per second |
| `mute(bool $mute = true)` | Remove the audio track |
| `preserveOriginal(bool $preserve = true)` | Keep the original upload |
| `synchronous(?bool $synchronous = true)` | Process during the upload instead of on the queue |

```php title="app/Models/Product.php"
File::make('intro')->videos()->thumbnail(at: 3, width: 400)->compress(crf: 23)->codec('h264')->convert('mp4'),
```

### Audio

| Method | Description |
| --- | --- |
| `convert(string $format)` | `mp3`, `aac`, `m4a`, `ogg`, `opus`, `wav` or `flac` |
| `bitrate(int $kilobits)` | 8 to 512 kbit/s, not for `wav` or `flac` |
| `sampleRate(int $hertz)` | A standard rate such as 44100 or 48000 |
| `channels(int $channels)` | 1 to 8 channels |
| `preserveOriginal(bool $preserve = true)` | Keep the original upload |
| `synchronous(?bool $synchronous = true)` | Process during the upload instead of on the queue |

An audio fileable accepts `audio/*` files only, even though FFmpeg could read the sound of a video.

### FFmpeg and the queue

Video and audio processing needs FFmpeg and FFprobe. Install them on every server that uploads or runs the queue, and set their paths in the Uploader's `ffmpeg` config when they are not on the `PATH`:

```bash title="Terminal" no-line-numbers
sudo apt-get install ffmpeg
```

Processing is queued after the upload's transaction commits, so run a worker on the queue set in the Uploader's `processing` config:

```bash title="Terminal" no-line-numbers
php artisan queue:work
```

The file is attached at once, and its Upload holds the original until the job replaces it:

| `$file->upload->status` | Meaning |
| --- | --- |
| `null` | No processing was asked for |
| `pending` | Waiting for the queue; the original is served |
| `processing` | A worker is processing it |
| `completed` | The processed file replaced the original |
| `failed` | Processing failed; the original is still served |
| `skipped` | Processing did not apply, such as resizing an animated image |

An attachment's `is_active` is yours and is independent of the status: a pending video is still active. Listen to the Uploader's `UploadProcessed` and `UploadProcessingFailed` events to react when processing ends, and use `php artisan uploader:process` to retry failed uploads.

:::warning Missing FFmpeg
Asking for video or audio processing without FFmpeg throws the Uploader's `ProcessingUnavailableException` before anything is stored. Plain uploads, without processing, never need FFmpeg.
:::

:::warning Synchronous processing holds the write
With `synchronous()`, or the Uploader's `processing.sync`, FFmpeg runs inside the Has Files write: its transaction stays open and the owner row stays locked until processing ends. Other writes to that model wait meanwhile, and on MySQL they fail once `innodb_lock_wait_timeout` (50 seconds by default) passes. Keep video and audio on the queue, and use synchronous processing only for short files or scripts.
:::

### Existing uploads are never reprocessed

An `Upload` you attach is used as it is: its file, disk, visibility and thumbnail do not change, even when the fileable asks for processing. To get a processed copy, upload the file again through the fileable.
