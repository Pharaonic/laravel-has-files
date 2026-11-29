<?php

namespace Pharaonic\Laravel\Files\Tests\Feature;

use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Page;

class StringKeysTest extends KeyTypesTest
{
    protected function keyType(): string
    {
        return 'string';
    }

    public function test_string_owners(): void
    {
        $this->assertOwners(Page::create(['id' => 'about-us']), Page::create(['id' => 'contact']));
    }
}
