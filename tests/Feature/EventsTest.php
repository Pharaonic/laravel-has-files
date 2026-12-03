<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Pharaonic\Laravel\Files\Events\FileActivated;
use Pharaonic\Laravel\Files\Events\FileAttached;
use Pharaonic\Laravel\Files\Events\FileDeactivated;
use Pharaonic\Laravel\Files\Events\FileDetached;
use Pharaonic\Laravel\Files\Events\FilesReordered;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Post;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Product;

const FILE_EVENTS = [FileAttached::class, FileDetached::class, FileActivated::class, FileDeactivated::class, FilesReordered::class];

beforeEach(function () {
    Event::fake(FILE_EVENTS);
});

test('events are dispatched by default', function () {
    $product = Product::create(['name' => 'Laptop', 'attachments' => [$this->text('a.txt')]]);
    $product->file('attachments')->disable();

    Event::assertDispatchedTimes(FileAttached::class, 1);
    Event::assertDispatchedTimes(FileDeactivated::class, 1);
});

test('the config switch turns every event off', function () {
    config()->set('pharaonic.files.events', false);
    $product = Product::create(['name' => 'Laptop', 'attachments' => [$this->text('a.txt'), $this->text('b.txt')]]);

    $product->file('attachments')->disable();
    $product->file('attachments')->enable();
    $product->file('attachments')->reorder(array_reverse($product->file('attachments')->get()->modelKeys()));
    $product->file('attachments')->clear();

    foreach (FILE_EVENTS as $event) {
        Event::assertNotDispatched($event);
    }

    $this->assertSame(0, $product->file('attachments')->count(), 'The changes themselves still happen.');
});

test('without file events suppresses the changes made inside', function () {
    $product = Product::create(['name' => 'Laptop']);

    $result = Product::withoutFileEvents(function () use ($product) {
        $product->file('attachments')->add($this->text());

        return 'done';
    });

    $this->assertSame('done', $result);
    Event::assertNotDispatched(FileAttached::class);

    $product->file('attachments')->add($this->text('b.txt'));
    Event::assertDispatchedTimes(FileAttached::class, 1);
});

test('the scope applies to every model', function () {
    $post = Post::create(['title' => 'Hello']);

    Product::withoutFileEvents(fn () => $post->file('files_list')->add($this->text()));

    Event::assertNotDispatched(FileAttached::class);
});

test('scopes nest', function () {
    $product = Product::create(['name' => 'Laptop']);

    Product::withoutFileEvents(function () use ($product) {
        Product::withoutFileEvents(fn () => $product->file('attachments')->add($this->text('a.txt')));

        $product->file('attachments')->add($this->text('b.txt'));
    });

    Event::assertNotDispatched(FileAttached::class);

    $product->file('attachments')->add($this->text('c.txt'));
    Event::assertDispatchedTimes(FileAttached::class, 1);
});

test('events come back when the callback throws', function () {
    $product = Product::create(['name' => 'Laptop']);

    try {
        Product::withoutFileEvents(function () {
            throw new RuntimeException('Failed');
        });
        $this->fail('The exception was swallowed.');
    } catch (RuntimeException $e) {
        $this->assertSame('Failed', $e->getMessage());
    }

    $product->file('attachments')->add($this->text());
    Event::assertDispatchedTimes(FileAttached::class, 1);
});

test('a change made inside the scope stays silent when its transaction commits later', function () {
    $product = Product::create(['name' => 'Laptop']);

    DB::transaction(function () use ($product) {
        Product::withoutFileEvents(fn () => $product->file('attachments')->add($this->text('a.txt')));

        $product->file('attachments')->add($this->text('b.txt'));
    });

    Event::assertDispatchedTimes(FileAttached::class, 1);
    Event::assertDispatched(FileAttached::class, fn (FileAttached $event) => $event->file->upload?->name === 'b.txt');
});

test('a rolled back change dispatches nothing inside or outside the scope', function () {
    $product = Product::create(['name' => 'Laptop']);

    try {
        DB::transaction(function () use ($product) {
            $product->file('attachments')->add($this->text('a.txt'));
            Product::withoutFileEvents(fn () => $product->file('attachments')->add($this->text('b.txt')));

            throw new RuntimeException('Rolled back');
        });
    } catch (RuntimeException $e) {
    }

    Event::assertNotDispatched(FileAttached::class);
    $this->assertSame(0, $product->file('attachments')->count());
});

test('eloquent model events are not suppressed', function () {
    $created = 0;
    Product::created(function () use (&$created) {
        $created++;
    });

    Product::withoutFileEvents(fn () => Product::create(['name' => 'Laptop', 'attachments' => [$this->text()]]));

    $this->assertSame(1, $created);
    Event::assertNotDispatched(FileAttached::class);
});

test('detaching on delete follows the scope', function () {
    $product = Product::create(['name' => 'Laptop', 'attachments' => [$this->text()]]);

    Product::withoutFileEvents(fn () => $product->delete());

    Event::assertNotDispatched(FileDetached::class);
});
