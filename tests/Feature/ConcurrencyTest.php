<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Pharaonic\Laravel\Files\Definitions\File as Definition;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Product;
use Pharaonic\Laravel\Files\Tests\TestCase;
use Throwable;

/**
 * Locks are checked on MySQL, MariaDB and PostgreSQL, where a second connection
 * can wait on them. SQLite serializes writers on the whole database instead.
 */
class ConcurrencyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if ($this->engine() === 'sqlite') {
            $this->markTestSkipped('Row locks need MySQL, MariaDB or PostgreSQL (FILES_DB).');
        }

        config()->set('database.connections.second', self::connection());
    }

    protected function tearDown(): void
    {
        Product::$extra = [];
        DB::disconnect('second');

        parent::tearDown();
    }

    private function lockedFromAnotherConnection(Product $product): bool
    {
        $second = DB::connection('second');

        if ($this->engine() === 'pgsql') {
            $second->statement("SET lock_timeout = '500ms'");
        } else {
            $second->statement('SET SESSION innodb_lock_wait_timeout = 1');
        }

        try {
            $second->transaction(fn () => $second->table('products')->where('id', $product->id)->lockForUpdate()->first());

            return false;
        } catch (QueryException $e) {
            return true;
        }
    }

    public function test_an_empty_fileable_is_locked_while_a_file_is_added(): void
    {
        $locked = null;
        Product::$extra = [Definition::make('probe')->multiple()->validateUsing(function ($input, Product $owner) use (&$locked) {
            $locked = $this->lockedFromAnotherConnection($owner);
        })];
        $product = Product::create(['name' => 'Laptop']);

        $product->file('probe')->add($this->text());

        $this->assertTrue($locked, 'The owner row was not locked during the write.');
        $this->assertFalse($this->lockedFromAnotherConnection($product), 'The lock is released after the commit.');
    }

    public function test_the_unique_position_index_backs_the_lock(): void
    {
        $product = Product::create(['name' => 'Laptop', 'gallery' => [$this->image()]]);
        $row = (array) DB::table('files')->first();
        unset($row['id']);

        try {
            DB::table('files')->insert($row);
            $this->fail('Two files shared one position.');
        } catch (Throwable $e) {
            $this->assertInstanceOf(QueryException::class, $e);
        }

        $product->file('gallery')->reorder($product->file('gallery')->get()->modelKeys());
        $this->assertSame(1, $product->file('gallery')->count());
    }

    public function test_competing_processes_keep_positions_contiguous(): void
    {
        $product = Product::create(['name' => 'Laptop']);
        $script = dirname(__DIR__).'/Fixtures/Processes/add-files.php';
        $processes = [];

        foreach (['first', 'second', 'third'] as $label) {
            $process = proc_open([PHP_BINARY, $script, (string) $product->id, '5', $label], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            $this->assertIsResource($process);
            $processes[$label] = [$process, $pipes];
        }

        foreach ($processes as $label => [$process, $pipes]) {
            $output = stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);

            $this->assertSame(0, proc_close($process), "The {$label} writer failed: {$output}");
        }

        $positions = DB::table('files')->where('name', 'attachments')->orderBy('position')->pluck('position')->map(fn ($position) => (int) $position)->all();
        $this->assertSame(range(1, 15), $positions, 'Fifteen files from three processes, at positions 1 to 15.');
    }
}
