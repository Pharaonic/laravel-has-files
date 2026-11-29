---
view: components.home.faq
badge: FAQ
title: "{package.name}"
highlight: Questions
subtitle: "Quick answers about installing and using {package.name}."
---

## What is {package.name}?

{card.description} It's a free, open-source {technology.name} package by Pharaonic.

## How do I install {package.name}?

Run `composer require {package.composer}` in your project's root directory, then `php artisan migrate`.

## What does {package.name} require?

The latest release requires {package.requiresText}. FFmpeg is needed only for video and audio processing.

## Does it replace Has Images?

Yes. Images are a fileable type now: declare them with `images()`.

## Are thumbnails made automatically?

No. Files are stored as they are uploaded. Call `thumbnail()` on a definition to make thumbnails, and the other processing methods for resizing, conversion or compression.

## Can one upload belong to several models?

Yes. Attach an existing `Upload` to as many models as you like; each attachment has its own position, activation and metadata, and the upload is never deleted while one of them uses it.

## Is {package.name} free to use?

Yes. {package.name} is open source under the {package.license} license, so you can use it in personal and commercial projects.

## Where can I find the {package.name} documentation?

Read the [{package.name} documentation]({package.docsUrl}) for setup, configuration, and usage examples.

## How do I report a bug or contribute to {package.name}?

Open an issue or a pull request on [GitHub]({package.githubUrl}), ask in [GitHub Discussions](https://github.com/orgs/Pharaonic/discussions), or chat with us on [Discord](https://discord.gg/XQG9RhvEvf).
