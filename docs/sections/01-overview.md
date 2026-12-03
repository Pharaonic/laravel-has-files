:::badges
- Laravel Package {color=blue}
- {release.label} {color=green}
- {package.license} License {color=purple}
- AI Ready {color=violet}
:::

# Has Files

Has Files attaches files to your Eloquent models. A model declares its fileables in one `fileables()` method, such as a single `cover` image, an ordered `gallery`, an `intro` video or a `media` list mixing images and PDFs. Reading `$product->file('gallery')` gives you a handler that lists, adds, orders, enables and removes files. Assigning files in `create()` or `update()` saves them with the model. Storage, URLs, thumbnails and processing come from [Laravel Uploader](https://pharaonic.dev/packages/laravel/uploader), so every file is an Uploader `Upload`.

:::success AI Ready
Has Files ships Laravel Boost resources: a guideline loaded in every session and a `has-files-development` skill (installed by Boost 2) loaded when your agent attaches, reads or manages model files. Boost 1 (Laravel 12.28.1 or later) installs the guideline; Boost 2 (Laravel 12.41.1 or later) also installs the skill. Run `php artisan boost:install` and Claude Code, Cursor, Codex, Copilot or Gemini CLI declare fileables and handle files correctly. See [AI Ready](#ai-ready).
:::

:::features
### Typed Fileables {icon="grid"}
Declare images, videos, audio, documents, archives or a mixed list, each with only the settings that apply to it.

### Single or Ordered {icon="lines"}
One file by default, or an ordered list with append, insert, move and reorder.

### Saved With the Model {icon="database"}
Files given to create, update or save are checked before the model is written, then stored with it.

### Checked by Content {icon="shield-check"}
File types are detected from the content, never from the name, with size, count and custom rules.

### Activation and Metadata {icon="switch"}
Enable or disable each file and keep captions or alt text with it, without touching the upload.

### Processing on Request {icon="pencil"}
Thumbnails, resizing, conversion and FFmpeg video and audio processing, only when you ask for them.

### Shared Uploads {icon="share"}
Attach one upload to several models; it is never deleted while a file still uses it.

### Safe Concurrency {icon="lock"}
Writes lock the owner row, so two requests never break the order or the file limit.

### AI Ready {icon="bot"}
Laravel Boost guideline and skill included, so php artisan boost:install teaches your coding agent the package.
:::

:::info Quick Tip
Eager load `files` when you list models, and every fileable reads from it without another query.
:::
