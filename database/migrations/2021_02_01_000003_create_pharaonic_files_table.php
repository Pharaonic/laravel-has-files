<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Pharaonic\Laravel\Files\Support\Config;
use Pharaonic\Laravel\Uploader\Models\Upload;

class CreatePharaonicFilesTable extends Migration
{
    /**
     * @return string|null
     */
    public function getConnection()
    {
        return Config::connection();
    }

    /**
     * Create the files table, on the configured connection and with the
     * configured table name and owner key type.
     *
     * @return void
     */
    public function up()
    {
        $table = Config::table();
        $keyType = Config::keyType();
        $schema = Schema::connection($this->getConnection());
        $uploads = new Upload;
        $foreign = $schema->getConnection()->getName() === $uploads->getConnection()->getName();

        $schema->create($table, function (Blueprint $blueprint) use ($table, $keyType, $foreign, $uploads) {
            $blueprint->bigIncrements('id');
            $blueprint->string('fileable_type');

            switch ($keyType) {
                case 'uuid':
                    $blueprint->uuid('fileable_id');

                    break;
                case 'ulid':
                    $blueprint->char('fileable_id', 26);

                    break;
                case 'string':
                    $blueprint->string('fileable_id');

                    break;
                default:
                    $blueprint->unsignedBigInteger('fileable_id');
            }

            $blueprint->unsignedBigInteger('upload_id');
            $blueprint->string('name', 100);
            $blueprint->unsignedInteger('position')->default(1);
            $blueprint->boolean('is_active')->default(true);
            $blueprint->boolean('owns_upload')->default(false);
            $blueprint->json('meta')->nullable();
            $blueprint->timestamps();

            $blueprint->unique(['fileable_type', 'fileable_id', 'name', 'position'], $table.'_owner_position_unique');
            $blueprint->index('upload_id', $table.'_upload_id_index');

            // Only when both tables share a connection. An upload in use
            // cannot be deleted; remove its files first.
            if ($foreign) {
                $foreignKey = $blueprint->foreign('upload_id', $table.'_upload_fk');
                $foreignKey->offsetSet('references', $uploads->getKeyName());
                $foreignKey->offsetSet('on', $uploads->getTable());
                $foreignKey->offsetSet('onDelete', 'restrict');
            }
        });
    }

    /**
     * @return void
     */
    public function down()
    {
        Schema::connection($this->getConnection())->dropIfExists(Config::table());
    }
}
