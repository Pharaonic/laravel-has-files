---
name: Has Files

action:
  label: View on Packagist
  href: "{package.packagistUrl}"

views: components.packages

breadcrumbs:
  - label: Home
    href: route:home
  - label: Packages
    href: route:packages.index
  - label: "{technology.name} Packages"
    href: "url:/packages/{technology.slug}"
  - label: "{package.name}"

card:
  topic: media
  icon: paper-clip
  tags: files attachments images gallery media video audio documents eloquent uploads ordering thumbnails ai-ready laravel-boost
  description: Attach images, videos, audio, documents and other files to Eloquent models, with typed declarations, ordering, activation, metadata and processing through Laravel Uploader.

seo:
  title: "{package.fullName} - Eloquent File Attachments, Galleries and Media"
  description: "{package.name} is a Laravel package that attaches images, videos, audio and documents to Eloquent models, with ordered galleries, activation, metadata and on-request processing. {package.downloadsShort}+ downloads, {package.license} licensed."
  keywords: laravel files, laravel attachments, eloquent attachments, laravel gallery, laravel images, laravel media, model files, laravel video upload, polymorphic files, laravel has images, laravel boost, ai ready
  author: Pharaonic
  images:
    - "{package.cover}"
  openGraph:
    type: website
    siteName: Pharaonic
  twitter:
    card: summary_large_image

schema:
  "@type": SoftwareSourceCode
  name: "{package.name}"
  description: "{package.name} is a Laravel package that attaches images, videos, audio and documents to Eloquent models, with ordered galleries, activation, metadata and on-request processing."
  image: "{package.cover}"
  codeRepository: "{package.githubUrl}"
  programmingLanguage: PHP
  runtimePlatform: "{technology.name}"
  version: "{package.version}"
  datePublished: "{package.publishedAt}"
  dateModified: "{package.updatedAt}"
  license: "https://opensource.org/licenses/{package.license}"
  isAccessibleForFree: true
  sameAs:
    - "{package.githubUrl}"
    - "{package.packagistUrl}"
  author:
    "@id": url:/#organization
  publisher:
    "@id": url:/#organization
  interactionStatistic:
    "@type": InteractionCounter
    interactionType: https://schema.org/DownloadAction
    userInteractionCount: "{package.downloads}"
---
