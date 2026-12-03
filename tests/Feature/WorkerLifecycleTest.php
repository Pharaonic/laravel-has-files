<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Pharaonic\Laravel\Files\Events\FileAttached;
use Pharaonic\Laravel\Files\Models\File;
use Pharaonic\Laravel\Files\Support\Resolve;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Product;

/*
 * Consecutive jobs in one long-lived application, as in a queue worker or
 * Octane: nothing one job leaves behind reaches the next.
 */

/**
 * Run a "job" the way a worker does: a failure is caught and the worker goes on.
 */
function runJob(callable $callback): void
{
    try {
        $callback();
    } catch (RuntimeException $e) {
    }
}

test('a failed job leaves no event for the next one', function () {
    Event::fake([FileAttached::class]);
    $product = Product::create(['name' => 'Laptop']);

    runJob(fn () => DB::transaction(function () use ($product) {
        $product->file('attachments')->add($this->text('a.txt'));

        throw new RuntimeException('Job failed');
    }));
    runJob(fn () => DB::transaction(fn () => $product->file('attachments')->add($this->text('b.txt'))));

    Event::assertDispatchedTimes(FileAttached::class, 1);
    Event::assertDispatched(FileAttached::class, fn (FileAttached $event) => $event->file->upload?->name === 'b.txt');
    $this->assertSame(['b.txt'], $product->file('attachments')->get()->map(fn (File $file) => $file->upload?->name)->all());
});

test('a suppressing job that fails does not silence the next one', function () {
    Event::fake([FileAttached::class]);
    $product = Product::create(['name' => 'Laptop']);

    runJob(fn () => Product::withoutFileEvents(function () use ($product) {
        $product->file('attachments')->add($this->text('a.txt'));

        throw new RuntimeException('Job failed');
    }));
    runJob(fn () => $product->file('attachments')->add($this->text('b.txt')));

    Event::assertDispatchedTimes(FileAttached::class, 1);
});

test('values assigned to an unsaved model do not reach another instance', function () {
    runJob(function () {
        $product = Product::find(Product::create(['name' => 'Laptop'])->getKey());
        $product?->fill(['attachments' => [$this->text('a.txt')]]);

        throw new RuntimeException('Job failed before save()');
    });

    runJob(function () {
        $product = Product::query()->firstOrFail();
        $product->update(['name' => 'Renamed']);
    });

    $this->assertSame(0, File::query()->count());
});

test('the transactions singleton holds nothing between jobs', function () {
    $product = Product::create(['name' => 'Laptop']);
    $transactions = Resolve::transactions();

    runJob(fn () => DB::transaction(function () use ($product) {
        $product->file('attachments')->add($this->text('a.txt'));

        throw new RuntimeException('Job failed');
    }));
    runJob(fn () => DB::transaction(fn () => $product->file('attachments')->add($this->text('b.txt'))));

    $this->assertSame($transactions, Resolve::transactions(), 'The same instance serves both jobs.');
    $this->assertSame([], (fn () => $this->pending)->call($transactions), 'No callback is left pending after the jobs end.');
});
