<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Attachment model
    |--------------------------------------------------------------------------
    |
    | The Eloquent model of the attachment rows. A custom model must extend
    | \Pharaonic\Laravel\Files\Models\File.
    |
    */

    'model' => \Pharaonic\Laravel\Files\Models\File::class,

    /*
    |--------------------------------------------------------------------------
    | Table and connection
    |--------------------------------------------------------------------------
    |
    | The table holds one row per attached file. `null` uses the application's
    | default connection. The connection must be the one the owner models use:
    | every write locks the owner row and runs in one transaction with it.
    |
    */

    'table' => 'files',

    'connection' => null,

    /*
    |--------------------------------------------------------------------------
    | Owner key type
    |--------------------------------------------------------------------------
    |
    | The column type of `fileable_id`, matching the owners' primary keys:
    | integer, uuid, ulid or string. Read when the migration runs; changing it
    | afterwards needs a migration of your own.
    |
    */

    'key_type' => 'integer',

    /*
    |--------------------------------------------------------------------------
    | Soft deletes
    |--------------------------------------------------------------------------
    |
    | A hard delete always detaches the owner's files. A soft delete keeps them,
    | so restore() brings the model back with its files; turn this on to detach
    | them on a soft delete too.
    |
    */

    'detach_on_soft_delete' => false,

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
