<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Pharaonic\Laravel\Files\Events\FileAttached;
use Pharaonic\Laravel\Files\Models\File;
use Pharaonic\Laravel\Files\Support\Resolve;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Product;
use Pharaonic\Laravel\Files\Tests\TestCase;
use RuntimeException;

/**
 * Consecutive jobs in one long-lived application, as in a queue worker or
 * Octane: nothing one job leaves behind reaches the next.
 */
class WorkerLifecycleTest extends TestCase
{
    /**
     * Run a "job" the way a worker does: a failure is caught and the worker goes on.
     */
    private function job(callable $callback): void
    {
        try {
            $callback();
        } catch (RuntimeException $e) {
        }
    }

    public function test_a_failed_job_leaves_no_event_for_the_next_one(): void
    {
        Event::fake([FileAttached::class]);
        $product = Product::create(['name' => 'Laptop']);

        $this->job(fn () => DB::transaction(function () use ($product) {
            $product->file('attachments')->add($this->text('a.txt'));

            throw new RuntimeException('Job failed');
        }));
        $this->job(fn () => DB::transaction(fn () => $product->file('attachments')->add($this->text('b.txt'))));

        Event::assertDispatchedTimes(FileAttached::class, 1);
        Event::assertDispatched(FileAttached::class, fn (FileAttached $event) => $event->file->upload?->name === 'b.txt');
        $this->assertSame(['b.txt'], $product->file('attachments')->get()->map(fn (File $file) => $file->upload?->name)->all());
    }

    public function test_a_suppressing_job_that_fails_does_not_silence_the_next_one(): void
    {
        Event::fake([FileAttached::class]);
        $product = Product::create(['name' => 'Laptop']);

        $this->job(fn () => Product::withoutFileEvents(function () use ($product) {
            $product->file('attachments')->add($this->text('a.txt'));

            throw new RuntimeException('Job failed');
        }));
        $this->job(fn () => $product->file('attachments')->add($this->text('b.txt')));

        Event::assertDispatchedTimes(FileAttached::class, 1);
    }

    public function test_values_assigned_to_an_unsaved_model_do_not_reach_another_instance(): void
    {
        $this->job(function () {
            $product = Product::find(Product::create(['name' => 'Laptop'])->getKey());
            $product?->fill(['attachments' => [$this->text('a.txt')]]);

            throw new RuntimeException('Job failed before save()');
        });

        $this->job(function () {
            $product = Product::query()->firstOrFail();
            $product->update(['name' => 'Renamed']);
        });

        $this->assertSame(0, File::query()->count());
    }

    public function test_the_transactions_singleton_holds_nothing_between_jobs(): void
    {
        $product = Product::create(['name' => 'Laptop']);
        $transactions = Resolve::transactions();

        $this->job(fn () => DB::transaction(function () use ($product) {
            $product->file('attachments')->add($this->text('a.txt'));

            throw new RuntimeException('Job failed');
        }));
        $this->job(fn () => DB::transaction(fn () => $product->file('attachments')->add($this->text('b.txt'))));

        $this->assertSame($transactions, Resolve::transactions(), 'The same instance serves both jobs.');
        $this->assertSame([], (fn () => $this->pending)->call($transactions), 'No callback is left pending after the jobs end.');
    }
}
