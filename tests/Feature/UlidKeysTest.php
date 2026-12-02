<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Tests\Feature;

use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Page;

class UlidKeysTest extends KeyTypesTest
{
    protected function keyType(): string
    {
        return 'ulid';
    }

    public function test_ulid_owners(): void
    {
        $this->assertOwners(Page::create(['id' => '01JDQ2Z8Y6X4N5M3K2J1H0G9F8']), Page::create(['id' => '01JDQ2Z8Y6X4N5M3K2J1H0G9F9']));
    }
}
