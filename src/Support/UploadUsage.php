<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Support;

/**
 * Whether a file of any model uses an upload. Global scopes of a custom file
 * model are ignored, so a hidden row still counts.
 *
 * @internal
 */
final class UploadUsage
{
    public static function exists(int $uploadId): bool
    {
        return Config::model()::query()->withoutGlobalScopes()->where('upload_id', $uploadId)->exists();
    }
}
