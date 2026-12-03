<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Support;

/**
 * The MIME types of each file type. The lists do not overlap, so a MIME type
 * belongs to one type at most.
 *
 * @internal
 */
final class MimeTypes
{
    public const IMAGE = 'image';

    public const VIDEO = 'video';

    public const AUDIO = 'audio';

    public const DOCUMENT = 'document';

    public const ARCHIVE = 'archive';

    /**
     * Raster images the Uploader can read. SVG is left out: it can carry scripts.
     *
     * @var list<string>
     */
    private const IMAGES = [
        'image/jpeg',
        'image/pjpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'image/bmp',
        'image/x-ms-bmp',
        'image/avif',
    ];

    /**
     * @var list<string>
     */
    private const DOCUMENTS = [
        'application/pdf',
        'application/msword',
        'application/vnd.ms-excel',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'application/vnd.oasis.opendocument.text',
        'application/vnd.oasis.opendocument.spreadsheet',
        'application/vnd.oasis.opendocument.presentation',
        'application/rtf',
        'text/rtf',
        'text/plain',
        'text/csv',
    ];

    /**
     * @var list<string>
     */
    private const ARCHIVES = [
        'application/zip',
        'application/x-zip-compressed',
        'application/x-7z-compressed',
        'application/x-rar',
        'application/x-rar-compressed',
        'application/vnd.rar',
        'application/x-tar',
        'application/gzip',
        'application/x-gzip',
        'application/x-bzip2',
        'application/x-xz',
    ];

    /**
     * The type a MIME type belongs to, or null.
     */
    public static function typeOf(string $mime): ?string
    {
        $mime = strtolower($mime);

        foreach ([self::IMAGE, self::VIDEO, self::AUDIO, self::DOCUMENT, self::ARCHIVE] as $type) {
            if (self::belongsTo($mime, $type)) {
                return $type;
            }
        }

        return null;
    }

    public static function belongsTo(string $mime, string $type): bool
    {
        $mime = strtolower($mime);

        switch ($type) {
            case self::IMAGE:
                return in_array($mime, self::IMAGES, true);
            case self::VIDEO:
                return str_starts_with($mime, 'video/');
            case self::AUDIO:
                return str_starts_with($mime, 'audio/');
            case self::DOCUMENT:
                return in_array($mime, self::DOCUMENTS, true);
            case self::ARCHIVE:
                return in_array($mime, self::ARCHIVES, true);
        }

        return false;
    }

    /**
     * Whether the MIME type matches one of the patterns (`type/subtype` or `type/*`).
     *
     * @param  list<string>  $patterns
     */
    public static function matches(string $mime, array $patterns): bool
    {
        $mime = strtolower($mime);

        foreach ($patterns as $pattern) {
            if ($pattern === $mime || (str_ends_with($pattern, '/*') && str_starts_with($mime, substr($pattern, 0, -1)))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether a pattern can match a MIME type of the given type.
     */
    public static function patternFits(string $pattern, string $type): bool
    {
        if (! str_ends_with($pattern, '/*')) {
            return self::belongsTo($pattern, $type);
        }

        $prefix = substr($pattern, 0, -1);
        $lists = [self::IMAGE => self::IMAGES, self::DOCUMENT => self::DOCUMENTS, self::ARCHIVE => self::ARCHIVES];

        if (isset($lists[$type])) {
            foreach ($lists[$type] as $mime) {
                if (str_starts_with($mime, $prefix)) {
                    return true;
                }
            }

            return false;
        }

        return str_starts_with($type.'/', $prefix) || str_starts_with($prefix, $type.'/');
    }
}
