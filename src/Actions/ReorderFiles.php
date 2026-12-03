<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Actions;

use InvalidArgumentException;
use Pharaonic\Laravel\Files\Support\Attachments;
use Pharaonic\Laravel\Files\Support\Key;

/**
 * Order a multiple fileable by a list of every file id, each exactly once.
 *
 * @internal
 */
final class ReorderFiles
{
    public function __construct(private Attachments $attachments)
    {
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function handle(string $name, array $ids): void
    {
        $order = self::ids($ids);

        $expected = Key::ints($this->attachments->fresh($name)->modelKeys());
        $given = $order;
        sort($expected);
        sort($given);

        if ($given !== $expected) {
            throw new InvalidArgumentException('The order must list every file of the ['.$name.'] fileable exactly once, and no other file.');
        }

        (new OrderFiles($this->attachments))->handle($name, $order);
    }

    /**
     * @param  array<int, int|string>  $ids
     * @return list<int>
     */
    private static function ids(array $ids): array
    {
        $order = [];

        foreach ($ids as $id) {
            if (is_string($id) && ! ctype_digit($id)) {
                throw new InvalidArgumentException('The order must list file ids.');
            }

            $order[] = (int) $id;
        }

        return $order;
    }
}
