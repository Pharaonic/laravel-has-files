---
view: components.packages.features
variant: compact
badge: Key Features
title: Everything a model needs for its files
subtitle: One fileables() method declares them; handlers do the rest.
items:
  - icon: grid
    title: Typed Fileables
    text: "`images()`, `videos()`, `audios()`, `documents()`, `archives()` and `mixed()`, each with only its own settings."
  - icon: lines
    title: Ordered Lists
    text: "`multiple()` fileables keep positions from 1, with `add()` at a position, moves and `reorder()`."
  - icon: database
    title: Saved With the Model
    text: "Give files to `create()` or `update()`: they are checked before the model is written and stored right after it."
  - icon: switch
    title: Activation and Metadata
    text: "`disable()` a file without deleting it, and keep alt text or captions with `setMeta()`."
  - icon: pencil
    title: Processing on Request
    text: "Thumbnails, resizing, WebP conversion and FFmpeg video processing, only when a definition asks."
  - icon: lock
    title: Safe by Design
    text: Types checked from content, owner-row locks for concurrent writes, and shared uploads never deleted while in use.
  - icon: bot
    title: AI Ready
    text: "Ships a Laravel Boost guideline and a `has-files-development` skill, so `php artisan boost:install` teaches Claude Code, Cursor, Codex or Copilot the package. The guideline needs Laravel 12.28.1+; the skill needs Boost 2 on Laravel 12.41.1+."
---
