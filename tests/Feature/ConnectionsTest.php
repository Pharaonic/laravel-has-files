<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Tests\Feature;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Product;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\TenantProduct;
use Pharaonic\Laravel\Files\Tests\TestCase;
use Pharaonic\Laravel\Uploader\Models\Upload;
use RuntimeException;

/**
 * Owners and files on a named connection, uploads on the default one.
 */
class ConnectionsTest extends TestCase
{
    protected function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('database.connections.tenant', self::connection());
    }

    private function useTenant(): void
    {
        config()->set('pharaonic.files.connection', 'tenant');
        config()->set('pharaonic.files.table', 'tenant_files');

        Schema::connection('tenant')->create('tenant_products', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name')->nullable();
            $table->timestamps();
        });

        (new \CreatePharaonicFilesTable)->up();
    }

    public function test_a_named_connection_holds_the_files(): void
    {
        $this->useTenant();

        $product = TenantProduct::create(['name' => 'Laptop', 'cover' => $this->image(), 'gallery' => [$this->image(), $this->image()]]);

        $this->assertSame(3, DB::connection('tenant')->table('tenant_files')->count());
        $this->assertSame(3, Upload::query()->count(), 'Uploads stay on the default connection.');
        $this->assertTrue($product->file('cover')->exists());
        $this->assertSame(2, TenantProduct::with('files.upload')->findOrFail($product->id)->file('gallery')->count());

        $product->delete();

        $this->assertSame(0, DB::connection('tenant')->table('tenant_files')->count());
        $this->assertSame(0, Upload::query()->count(), 'The uploads it created are deleted after the commit.');
    }

    public function test_uploads_on_another_connection_are_deleted_on_rollback(): void
    {
        $this->useTenant();
        $product = TenantProduct::create(['name' => 'Laptop']);

        $image = $this->image();

        try {
            DB::connection('tenant')->transaction(function () use ($product, $image) {
                $product->file('gallery')->add($image);

                throw new RuntimeException('Later failure');
            });
        } catch (RuntimeException $e) {
            $this->assertSame('Later failure', $e->getMessage());
        }

        $this->assertSame(0, DB::connection('tenant')->table('tenant_files')->count());
        $this->assertSame(0, Upload::query()->count());
    }

    public function test_a_reused_upload_stays_locked_until_the_files_commit(): void
    {
        $this->useTenant();
        $first = TenantProduct::create(['name' => 'Laptop', 'cover' => $this->image()]);
        $upload = $first->file('cover')->get()?->upload;
        $this->assertInstanceOf(Upload::class, $upload);
        $second = TenantProduct::create(['name' => 'Phone']);

        $levels = [];
        DB::listen(function (QueryExecuted $query) use (&$levels) {
            if ($query->connectionName !== 'tenant' && str_contains($query->sql, 'uploads') && str_contains($query->sql, 'exists')) {
                $levels[] = $query->connection->transactionLevel();
            }
        });

        $second->file('cover')->set($upload);

        $this->assertNotEmpty($levels);
        $this->assertGreaterThan(0, min($levels), 'The lock on the reused upload runs inside a transaction on the uploads connection.');
        $this->assertSame(0, DB::connection()->transactionLevel());
    }

    public function test_the_database_refuses_to_delete_an_upload_in_use(): void
    {
        $product = Product::create(['name' => 'Laptop', 'cover' => $this->image()]);
        $id = $product->file('cover')->get()?->upload_id;

        try {
            DB::table('uploads')->where('id', $id)->delete();
            $this->fail('The upload of a file was deleted.');
        } catch (QueryException $e) {
            $this->assertNotNull(Upload::query()->find($id));
        }

        $this->assertTrue($product->file('cover')->exists());
    }
}
