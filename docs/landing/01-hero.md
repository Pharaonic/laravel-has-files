---
view: components.packages.package-hero
badges:
  - label: Laravel Package
    color: blue
  - label: "{package.latestVersionLabel}"
    color: green
  - label: "{package.license} License"
    color: purple
  - label: "{package.downloadsShort}+ downloads"
    color: blue
  - label: AI Ready · Laravel Boost
    color: violet
eyebrow: "{package.name}"
title: Files on your models
highlight: in one declaration
buttons:
  - label: View Full Documentation
    href: "{card.docsUrl}"
    style: primary
    icon: arrow-right
  - label: View on GitHub
    href: "{package.githubUrl}"
    style: ghost
    external: true
install: "{card.install}"
labels:
  copy: Copy
  copied: Copied!
---

Declare a cover image, an ordered gallery, an intro video or a mixed media list on any Eloquent model, then read and manage them as `$product->file('gallery')`. Files are checked by their content before the model is written, saved right after it, and processed by Laravel Uploader only when you ask. It is AI ready: `php artisan boost:install` teaches your coding agent the whole package through Laravel Boost.
