<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Connection
    |--------------------------------------------------------------------------
    |
    | The connection of the files table. `null` uses the application's default
    | connection. It must be the one the owner models use: every write locks
    | the owner row and runs in one transaction with it.
    |
    */

    'connection' => null,

    /*
    |--------------------------------------------------------------------------
    | Attachment model and table
    |--------------------------------------------------------------------------
    |
    | The Eloquent model of the attachment rows and its table, one row per
    | attached file. A custom model must extend
    | \Pharaonic\Laravel\Files\Models\File.
    |
    */

    'model' => \Pharaonic\Laravel\Files\Models\File::class,

    'table' => 'files',

    /*
    |--------------------------------------------------------------------------
    | Owner key type
    |--------------------------------------------------------------------------
    |
    | The column type of `fileable_id`, matching the owners' primary keys:
    | integer, uuid, ulid or string (a 255-character string column). Read when
    | the migration runs; changing it afterwards needs a migration of your own.
    |
    */

    'key_type' => 'integer',

    /*
    |--------------------------------------------------------------------------
    | Events
    |--------------------------------------------------------------------------
    |
    | Dispatch the FileAttached, FileDetached, FileActivated, FileDeactivated
    | and FilesReordered events after each change commits. Turn this off to
    | dispatch none; Model::withoutFileEvents() suppresses them for one call.
    |
    */

    'events' => true,

    /*
    |--------------------------------------------------------------------------
    | Clean-up on deletion
    |--------------------------------------------------------------------------
    |
    | A soft delete keeps the owner's files by default, so restore() brings the
    | model back with them. A permanent delete (forceDelete(), or delete() on a
    | model without SoftDeletes) detaches them. `cleanup_on_soft_delete`
    | replaces the deprecated `detach_on_soft_delete`, which is still read.
    |
    */

    'cleanup_on_soft_delete' => false,

    'cleanup_on_force_delete' => true,

    /*
    |--------------------------------------------------------------------------
    | Replaced uploads
    |--------------------------------------------------------------------------
    |
    | When a file is replaced, its row is detached and the upload Has Files
    | created for it is deleted. Turn this on to keep that upload, unlinked from
    | the model. A fileable overrides it with keepReplacedUploads().
    |
    */

    'keep_replaced_uploads' => false,

];
