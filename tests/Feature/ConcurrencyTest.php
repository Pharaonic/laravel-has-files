<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Pharaonic\Laravel\Files\Definitions\File as Definition;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Product;
use Pharaonic\Laravel\Files\Tests\TestCase;

/**
 * Locks are checked on MySQL, MariaDB and PostgreSQL, where a second connection
 * can wait on them. SQLite serializes writers on the whole database instead.
 */
beforeEach(function () {
    if ($this->engine() === 'sqlite') {
        $this->markTestSkipped('Row locks need MySQL, MariaDB or PostgreSQL (FILES_DB).');
    }

    config()->set('database.connections.second', TestCase::connection());
});

afterEach(function () {
    Product::$extra = [];
    DB::disconnect('second');
});

function lockedFromAnotherConnection(TestCase $test, Product $product): bool
{
    $second = DB::connection('second');

    if ($test->engine() === 'pgsql') {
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

test('an empty fileable is locked while a file is added', function () {
    $locked = null;
    Product::$extra = [Definition::make('probe')->multiple()->validateUsing(function ($input, Product $owner) use (&$locked) {
        $locked = lockedFromAnotherConnection($this, $owner);
    })];
    $product = Product::create(['name' => 'Laptop']);

    $product->file('probe')->add($this->text());

    $this->assertTrue($locked, 'The owner row was not locked during the write.');
    $this->assertFalse(lockedFromAnotherConnection($this, $product), 'The lock is released after the commit.');
});

test('the unique position index backs the lock', function () {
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
});

test('competing processes keep positions contiguous', function () {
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
});
