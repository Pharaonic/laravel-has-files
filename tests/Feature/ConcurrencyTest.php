<?php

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
