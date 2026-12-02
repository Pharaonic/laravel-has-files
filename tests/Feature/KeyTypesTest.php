<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Pharaonic\Laravel\Files\Models\File;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Item;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Page;
use Pharaonic\Laravel\Files\Tests\TestCase;

abstract class KeyTypesTest extends TestCase
{
    abstract protected function keyType(): string;

    protected function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('pharaonic.files.key_type', $this->keyType());
    }

    protected function createFixtureTables(): void
    {
        parent::createFixtureTables();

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
    protected function assertOwners(Page|Item $first, Page|Item $second): void
    {
        $first->docs = [$this->pdf(), $this->text()];
        $first->save();
        $second->docs = [$this->text()];
        $second->save();

        $this->assertSame($first->id, File::query()->where('name', 'docs')->orderBy('id')->value('fileable_id'));
        $this->assertSame(2, $first->file('docs')->count());
        $this->assertSame(1, $second->file('docs')->count());
        $this->assertSame(2, $first->newQuery()->with('files.upload')->findOrFail($first->id)->file('docs')->count());
        $this->assertSame([$first->id], $first->newQuery()->whereHasFile('docs')->whereKey($first->id)->pluck('id')->all());

        $first->delete();
        $this->assertSame(1, File::query()->where('name', 'docs')->count());
    }
}
