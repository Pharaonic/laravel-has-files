<?php

declare(strict_types=1);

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

    public function test_keys_up_to_255_characters_are_stored_unchanged(): void
    {
        $long = str_repeat('k', 255);

        $this->assertOwners(Page::create(['id' => $long]), Page::create(['id' => 'Ünïcode-Key']));
        $this->assertSame(['Ünïcode-Key'], \Pharaonic\Laravel\Files\Models\File::query()->pluck('fileable_id')->unique()->values()->all(), 'Has Files does not normalize keys.');
    }

    public function test_keys_differing_in_case_are_separate_owners_on_case_sensitive_engines(): void
    {
        if (in_array($this->engine(), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('MySQL and MariaDB compare with a case-insensitive collation, so such owners cannot coexist.');
        }

        $this->assertOwners(Page::create(['id' => 'About']), Page::create(['id' => 'about']));
    }
}
