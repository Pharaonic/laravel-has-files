<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Tests\Feature;

use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Item;

class UuidKeysTest extends KeyTypesTest
{
    protected function keyType(): string
    {
        return 'uuid';
    }

    public function test_uuid_owners(): void
    {
        $item = Item::create(['photo' => $this->image()]);
        $this->assertSame(36, strlen($item->id));
        $this->assertTrue($item->file('photo')->exists());

        $this->assertOwners(Item::create([]), Item::create([]));
    }
}
