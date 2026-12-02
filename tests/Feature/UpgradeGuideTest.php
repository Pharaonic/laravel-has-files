<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Tests\Feature;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Pharaonic\Laravel\Files\Models\File;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Product;
use Pharaonic\Laravel\Files\Tests\TestCase;

/**
 * Runs the 3.x migrations of the upgrade guide, read from the guide itself.
 */
class UpgradeGuideTest extends TestCase
{
    /**
     * The migration class in the guide's code block whose title names the file.
     */
    private function guideMigration(string $file, string $class): Migration
    {
        $guide = (string) file_get_contents(dirname(__DIR__, 2).'/docs/sections/15-upgrade-guide.md');
        $found = preg_match('/```php title="database\/migrations\/'.preg_quote($file, '/').'"\n(.*?)\n```/s', $guide, $match);
        $this->assertSame(1, $found, $file.' is not in the upgrade guide.');

        if (! class_exists($class, false)) {
            eval($match[1]);
        }

        $migration = new $class;
        $this->assertInstanceOf(Migration::class, $migration);

        return $migration;
    }

    public function test_the_3x_table_is_moved_aside_and_copied(): void
    {
        // The 3.x schema, as an application upgrading from it has it.
        Schema::drop('files');
        Schema::create('files', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('field');
            $table->unsignedBigInteger('upload_id');
            $table->string('model_type');
            $table->string('model_id');
            $table->timestamps();
        });

        $product = Product::create(['name' => 'Laptop']);
        $other = Product::create(['name' => 'Phone']);
        $uploads = [upload($this->pdf())->id, upload($this->text('a.txt'))->id, upload($this->text('b.txt'))->id];
        $now = now();

        foreach ([
            ['manual', $uploads[0], $product],
            ['attachments', $uploads[1], $product],
            ['attachments', $uploads[2], $product],
            ['attachments', $uploads[1], $other],
        ] as [$field, $upload, $owner]) {
            DB::table('files')->insert(['field' => $field, 'upload_id' => $upload, 'model_type' => $owner->getMorphClass(), 'model_id' => (string) $owner->id, 'created_at' => $now, 'updated_at' => $now]);
        }

        $this->guideMigration('2021_02_01_000002_rename_has_files_3x_table.php', 'RenameHasFiles3xTable')->up();
        $this->assertTrue(Schema::hasTable('files_v3'));
        $this->assertFalse(Schema::hasTable('files'));

        (new \CreatePharaonicFilesTable)->up();
        $this->guideMigration('2026_12_02_000000_copy_has_files_3x_rows.php', 'CopyHasFiles3xRows')->up();

        $this->assertFalse(Schema::hasTable('files_v3'));
        $this->assertSame($uploads[0], $product->file('manual')->get()?->upload_id);
        $this->assertSame([$uploads[1], $uploads[2]], $product->file('attachments')->get()->pluck('upload_id')->map(fn ($id) => (int) $id)->all());
        $this->assertSame([1, 2], $product->file('attachments')->get()->pluck('position')->map(fn ($p) => (int) $p)->all());
        $this->assertSame(1, $other->file('attachments')->count());
        $this->assertSame(4, File::query()->where('owns_upload', true)->count());

        $product->file('attachments')->clear();
        $this->assertSame(1, $other->file('attachments')->count(), 'An upload shared with another owner survives.');
    }

    public function test_the_rename_does_nothing_on_a_fresh_install(): void
    {
        $this->guideMigration('2021_02_01_000002_rename_has_files_3x_table.php', 'RenameHasFiles3xTable')->up();
        $this->guideMigration('2026_12_02_000000_copy_has_files_3x_rows.php', 'CopyHasFiles3xRows')->up();

        $this->assertTrue(Schema::hasTable('files'));
        $this->assertFalse(Schema::hasTable('files_v3'));
    }
}
