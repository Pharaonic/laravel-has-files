<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Actions;

use Pharaonic\Laravel\Files\Events\FilesReordered;
use Pharaonic\Laravel\Files\Support\Attachments;
use Pharaonic\Laravel\Files\Support\Key;

/**
 * Number the files of a fileable 1, 2, 3… in the order of the ids.
 *
 * The rows that move are first shifted past the highest position, so the
 * unique position index holds at every step.
 *
 * @internal
 */
final class OrderFiles
{
    public function __construct(private Attachments $attachments)
    {
    }

    /**
     * @param  array<int, int>  $ids
     */
    public function handle(string $name, array $ids, bool $event = true): void
    {
        $positions = [];

        foreach ($this->attachments->query($name)->toBase()->get(['id', 'position']) as $row) {
            $row = (array) $row;
            $positions[Key::int($row['id'] ?? null)] = Key::int($row['position'] ?? null);
        }

        $moves = [];

        foreach (array_values($ids) as $index => $id) {
            if (($positions[$id] ?? null) !== $index + 1) {
                $moves[$id] = $index + 1;
            }
        }

        if ($moves === [] || $positions === []) {
            return;
        }

        $this->attachments->query($name)->whereKey(array_keys($moves))->increment('position', max($positions));

        foreach ($moves as $id => $position) {
            $this->attachments->query($name)->whereKey($id)->update(['position' => $position]);
        }

        if ($event) {
            $this->attachments->dispatch(new FilesReordered($this->attachments->owner(), $name));
        }
    }
}
