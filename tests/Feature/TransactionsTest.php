<?php

declare(strict_types=1);

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Pharaonic\Laravel\Files\Support\Resolve;

/**
 * End the open transaction the way a failed commit does: the level drops, no event fires.
 */
function failCommit(Connection $connection): void
{
    $connection->getPdo()->rollBack();
    Closure::bind(fn () => $this->transactions = max(0, $this->transactions - 1), $connection, Connection::class)();
}

test('callbacks of a transaction ended without an event never reach a later commit', function () {
    $connection = DB::connection();
    $ran = [];

    $connection->beginTransaction();
    Resolve::transactions()->afterCommit($connection, function () use (&$ran) {
        $ran[] = 'stale commit';
    });
    Resolve::transactions()->afterRollback($connection, function () use (&$ran) {
        $ran[] = 'stale rollback';
    });
    failCommit($connection);
    $this->assertSame(0, $connection->transactionLevel());

    $connection->transaction(function () use ($connection, &$ran) {
        Resolve::transactions()->afterCommit($connection, function () use (&$ran) {
            $ran[] = 'fresh commit';
        });
    });

    $this->assertSame(['stale rollback', 'fresh commit'], $ran);
});

test('callbacks of a nested level ended without an event are discarded', function () {
    $connection = DB::connection();
    $ran = [];

    $connection->transaction(function () use ($connection, &$ran) {
        $connection->beginTransaction();
        Resolve::transactions()->afterCommit($connection, function () use (&$ran) {
            $ran[] = 'stale';
        });
        Closure::bind(fn () => $this->transactions--, $connection, Connection::class)();

        Resolve::transactions()->afterCommit($connection, function () use (&$ran) {
            $ran[] = 'outer';
        });
    });

    $this->assertSame(['outer'], $ran);
});
