<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Pharaonic\Laravel\Files\Events\FileActivated;
use Pharaonic\Laravel\Files\Events\FileAttached;
use Pharaonic\Laravel\Files\Events\FileDeactivated;
use Pharaonic\Laravel\Files\Events\FileDetached;
use Pharaonic\Laravel\Files\Events\FilesReordered;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Post;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Product;
use Pharaonic\Laravel\Files\Tests\TestCase;
use RuntimeException;

class EventsTest extends TestCase
{
    private const EVENTS = [FileAttached::class, FileDetached::class, FileActivated::class, FileDeactivated::class, FilesReordered::class];

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake(self::EVENTS);
    }

    public function test_events_are_dispatched_by_default(): void
    {
        $product = Product::create(['name' => 'Laptop', 'attachments' => [$this->text('a.txt')]]);
        $product->file('attachments')->disable();

        Event::assertDispatchedTimes(FileAttached::class, 1);
        Event::assertDispatchedTimes(FileDeactivated::class, 1);
    }

    public function test_the_config_switch_turns_every_event_off(): void
    {
        config()->set('pharaonic.files.events', false);
        $product = Product::create(['name' => 'Laptop', 'attachments' => [$this->text('a.txt'), $this->text('b.txt')]]);

        $product->file('attachments')->disable();
        $product->file('attachments')->enable();
        $product->file('attachments')->reorder(array_reverse($product->file('attachments')->get()->modelKeys()));
        $product->file('attachments')->clear();

        foreach (self::EVENTS as $event) {
            Event::assertNotDispatched($event);
        }

        $this->assertSame(0, $product->file('attachments')->count(), 'The changes themselves still happen.');
    }

    public function test_without_file_events_suppresses_the_changes_made_inside(): void
    {
        $product = Product::create(['name' => 'Laptop']);

        $result = Product::withoutFileEvents(function () use ($product) {
            $product->file('attachments')->add($this->text());

            return 'done';
        });

        $this->assertSame('done', $result);
        Event::assertNotDispatched(FileAttached::class);

        $product->file('attachments')->add($this->text('b.txt'));
        Event::assertDispatchedTimes(FileAttached::class, 1);
    }

    public function test_the_scope_applies_to_every_model(): void
    {
        $post = Post::create(['title' => 'Hello']);

        Product::withoutFileEvents(fn () => $post->file('files_list')->add($this->text()));

        Event::assertNotDispatched(FileAttached::class);
    }

    public function test_scopes_nest(): void
    {
        $product = Product::create(['name' => 'Laptop']);

        Product::withoutFileEvents(function () use ($product) {
            Product::withoutFileEvents(fn () => $product->file('attachments')->add($this->text('a.txt')));

            $product->file('attachments')->add($this->text('b.txt'));
        });

        Event::assertNotDispatched(FileAttached::class);

        $product->file('attachments')->add($this->text('c.txt'));
        Event::assertDispatchedTimes(FileAttached::class, 1);
    }

    public function test_events_come_back_when_the_callback_throws(): void
    {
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
    }

    public function test_a_change_made_inside_the_scope_stays_silent_when_its_transaction_commits_later(): void
    {
        $product = Product::create(['name' => 'Laptop']);

        DB::transaction(function () use ($product) {
            Product::withoutFileEvents(fn () => $product->file('attachments')->add($this->text('a.txt')));

            $product->file('attachments')->add($this->text('b.txt'));
        });

        Event::assertDispatchedTimes(FileAttached::class, 1);
        Event::assertDispatched(FileAttached::class, fn (FileAttached $event) => $event->file->upload?->name === 'b.txt');
    }

    public function test_a_rolled_back_change_dispatches_nothing_inside_or_outside_the_scope(): void
    {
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
    }

    public function test_eloquent_model_events_are_not_suppressed(): void
    {
        $created = 0;
        Product::created(function () use (&$created) {
            $created++;
        });

        Product::withoutFileEvents(fn () => Product::create(['name' => 'Laptop', 'attachments' => [$this->text()]]));

        $this->assertSame(1, $created);
        Event::assertNotDispatched(FileAttached::class);
    }

    public function test_detaching_on_delete_follows_the_scope(): void
    {
        $product = Product::create(['name' => 'Laptop', 'attachments' => [$this->text()]]);

        Product::withoutFileEvents(fn () => $product->delete());

        Event::assertNotDispatched(FileDetached::class);
    }
}
