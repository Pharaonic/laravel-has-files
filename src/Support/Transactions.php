<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Support;

use Closure;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Database\Events\TransactionCommitted;
use Illuminate\Database\Events\TransactionRolledBack;

/**
 * Callbacks run once the outermost transaction commits, or once the level they
 * were registered at rolls back. Laravel's own after-commit support starts at 8.19.
 *
 * Laravel lowers the transaction level without an event when a commit fails, so
 * an entry above the level a transaction ends at is treated as rolled back
 * before anything else runs: it never reaches a later, unrelated commit.
 *
 * @internal
 */
final class Transactions
{
    /**
     * @var array<string, array<int, array{level: int, commit: Closure|null, rollback: Closure|null}>>
     */
    private array $pending = [];

    /**
     * Run the callback after the transaction commits, or now when none is open.
     */
    public function afterCommit(ConnectionInterface $connection, Closure $callback): void
    {
        if ($connection->transactionLevel() === 0) {
            $this->discardAbove(self::name($connection), 0);
            $callback();

            return;
        }

        $this->push($connection, $callback, null);
    }

    /**
     * Run the callback if the current transaction level rolls back.
     */
    public function afterRollback(ConnectionInterface $connection, Closure $callback): void
    {
        if ($connection->transactionLevel() > 0) {
            $this->push($connection, null, $callback);
        }
    }

    /**
     * A transaction beginning at a level means the earlier ones at that level or above have ended.
     */
    public function began(TransactionBeginning $event): void
    {
        $this->discardAbove((string) $event->connectionName, $event->connection->transactionLevel() - 1);
    }

    public function committed(TransactionCommitted $event): void
    {
        $name = (string) $event->connectionName;
        $level = $event->connection->transactionLevel();

        // The transaction that committed was at $level + 1; anything above it ended unnoticed.
        $this->discardAbove($name, $level + 1);

        if (! isset($this->pending[$name])) {
            return;
        }

        if ($level > 0) {
            foreach ($this->pending[$name] as $index => $entry) {
                $this->pending[$name][$index]['level'] = min($entry['level'], $level);
            }

            return;
        }

        $entries = $this->pending[$name];
        unset($this->pending[$name]);

        foreach ($entries as $entry) {
            if ($entry['commit'] !== null) {
                ($entry['commit'])();
            }
        }
    }

    public function rolledBack(TransactionRolledBack $event): void
    {
        $name = (string) $event->connectionName;
        $level = $event->connection->transactionLevel();

        if (! isset($this->pending[$name])) {
            return;
        }

        $this->discardAbove($name, $level);
    }

    /**
     * Drop the entries registered above a level, running their rollback callbacks.
     */
    private function discardAbove(string $name, int $level): void
    {
        if (! isset($this->pending[$name])) {
            return;
        }

        $kept = [];
        $discarded = [];

        foreach ($this->pending[$name] as $entry) {
            if ($entry['level'] > $level) {
                $discarded[] = $entry;
            } else {
                $kept[] = $entry;
            }
        }

        if ($kept === []) {
            unset($this->pending[$name]);
        } else {
            $this->pending[$name] = $kept;
        }

        foreach ($discarded as $entry) {
            if ($entry['rollback'] !== null) {
                ($entry['rollback'])();
            }
        }
    }

    private function push(ConnectionInterface $connection, ?Closure $commit, ?Closure $rollback): void
    {
        $name = self::name($connection);
        $this->discardAbove($name, $connection->transactionLevel());

        $this->pending[$name][] = [
            'level' => $connection->transactionLevel(),
            'commit' => $commit,
            'rollback' => $rollback,
        ];
    }

    private static function name(ConnectionInterface $connection): string
    {
        return $connection instanceof \Illuminate\Database\Connection ? (string) $connection->getName() : '';
    }
}
