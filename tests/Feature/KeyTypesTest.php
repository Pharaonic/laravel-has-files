<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Pharaonic\Laravel\Files\Models\File;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Item;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Page;
use Pharaonic\Laravel\Files\Tests\TestCase;

/**
 * Recreate the files table for the key type, with owners keyed by UUID and by string.
 */
function useKeyType(string $type): void
{
    (new \CreatePharaonicFilesTable)->down();
    config()->set('pharaonic.files.key_type', $type);
    (new \CreatePharaonicFilesTable)->up();

    Schema::create('items', function (Blueprint $table) {
        $table->uuid('id')->primary();
        $table->timestamps();
    });

    Schema::create('pages', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->timestamps();
    });
}

/**
 * Two owners whose keys differ, with their files, read back and deleted.
 */
function assertOwners(TestCase $test, Page|Item $first, Page|Item $second): void
{
    $first->docs = [$test->pdf(), $test->text()];
    $first->save();
    $second->docs = [$test->text()];
    $second->save();

    $test->assertSame($first->id, File::query()->where('name', 'docs')->orderBy('id')->value('fileable_id'));
    $test->assertSame(2, $first->file('docs')->count());
    $test->assertSame(1, $second->file('docs')->count());
    $test->assertSame(2, $first->newQuery()->with('files.upload')->findOrFail($first->id)->file('docs')->count());
    $test->assertSame([$first->id], $first->newQuery()->whereHasFile('docs')->whereKey($first->id)->pluck('id')->all());

    $first->delete();
    $test->assertSame(1, File::query()->where('name', 'docs')->count());
}

test('uuid owners', function () {
    useKeyType('uuid');

    $item = Item::create(['photo' => $this->image()]);
    $this->assertSame(36, strlen($item->id));
    $this->assertTrue($item->file('photo')->exists());

    assertOwners($this, Item::create([]), Item::create([]));
});

test('ulid owners', function () {
    useKeyType('ulid');

    assertOwners($this, Page::create(['id' => '01JDQ2Z8Y6X4N5M3K2J1H0G9F8']), Page::create(['id' => '01JDQ2Z8Y6X4N5M3K2J1H0G9F9']));
});

test('string owners', function () {
    useKeyType('string');

    assertOwners($this, Page::create(['id' => 'about-us']), Page::create(['id' => 'contact']));
});

test('string keys up to 255 characters are stored unchanged', function () {
    useKeyType('string');
    $long = str_repeat('k', 255);

    assertOwners($this, Page::create(['id' => $long]), Page::create(['id' => 'Ünïcode-Key']));
    $this->assertSame(['Ünïcode-Key'], File::query()->pluck('fileable_id')->unique()->values()->all(), 'Has Files does not normalize keys.');
});

test('string keys differing in case are separate owners on case-sensitive engines', function () {
    if (in_array($this->engine(), ['mysql', 'mariadb'], true)) {
        $this->markTestSkipped('MySQL and MariaDB compare with a case-insensitive collation, so such owners cannot coexist.');
    }

    useKeyType('string');

    assertOwners($this, Page::create(['id' => 'About']), Page::create(['id' => 'about']));
});
