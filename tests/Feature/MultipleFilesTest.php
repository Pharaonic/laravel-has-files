<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Tests\Feature;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use LogicException;
use Pharaonic\Laravel\Files\Definitions\File as Definition;
use Pharaonic\Laravel\Files\Fileables\MultipleFiles;
use Pharaonic\Laravel\Files\Models\File;
use Pharaonic\Laravel\Files\Tests\Fixtures\Models\Product;
use Pharaonic\Laravel\Files\Tests\TestCase;
use Pharaonic\Laravel\Uploader\Models\Upload;

class MultipleFilesTest extends TestCase
{
    protected function tearDown(): void
    {
        Product::$extra = [];

        parent::tearDown();
    }

    /**
     * @return array<int, int>
     */
    private function order(MultipleFiles $files): array
    {
        return $files->get()->map(fn (File $file) => $file->position)->all();
    }

    /**
     * @return list<string>
     */
    private function names(MultipleFiles $files): array
    {
        return array_values($files->get()->map(fn (File $file) => (string) $file->upload?->name)->all());
    }

    public function test_an_empty_fileable(): void
    {
        $product = Product::create(['name' => 'Laptop']);

        $this->assertInstanceOf(MultipleFiles::class, $product->file('gallery'));
        $this->assertInstanceOf(Collection::class, $product->file('gallery')->get());
        $this->assertFalse($product->file('gallery')->exists());
        $this->assertCount(0, $product->file('gallery'));
        $this->assertNull($product->file('gallery')->first());
        $this->assertNull($product->file('gallery')->last());
        $this->assertNull($product->file('gallery')->at(1));
        $this->assertNull($product->file('gallery')->find(1));
        $this->assertSame([], iterator_to_array($product->file('gallery')));
    }

    public function test_files_are_appended_in_order(): void
    {
        $product = Product::create(['name' => 'Laptop']);

        $product->file('gallery')->add($this->image('a.jpg'));
        $product->file('gallery')->addMany([$this->image('b.jpg'), $this->image('c.jpg')]);

        $this->assertSame(['a.jpg', 'b.jpg', 'c.jpg'], $this->names($product->file('gallery')));
        $this->assertSame([1, 2, 3], $this->order($product->file('gallery')));
        $this->assertSame(3, $product->file('gallery')->count());
        $this->assertSame('a.jpg', $product->file('gallery')->first()?->upload?->name);
        $this->assertSame('c.jpg', $product->file('gallery')->last()?->upload?->name);
        $this->assertSame('b.jpg', $product->file('gallery')->at(2)?->upload?->name);
        $this->assertSame(['c.jpg', 'b.jpg', 'a.jpg'], $this->names($product->file('gallery')->reverse()));
        $this->assertSame(3, $product->file('gallery')->reverse()->at(3)?->position, 'Views keep the stored positions.');

        foreach ($product->file('gallery') as $index => $file) {
            $this->assertSame($index + 1, $file->position);
        }

        $this->assertSame([], $product->file('gallery')->addMany([])->all());
    }

    public function test_files_can_be_added_at_a_position(): void
    {
        $product = Product::create(['name' => 'Laptop']);
        $product->file('gallery')->addMany([$this->image('a.jpg'), $this->image('b.jpg')]);

        $c = $product->file('gallery')->add($this->image('c.jpg'), position: 2);
        $this->assertSame(2, $c->position);

        $d = $product->file('gallery')->prepend($this->image('d.jpg'));
        $this->assertSame(1, $d->position);

        $product->file('gallery')->add($this->image('e.jpg'), position: 5);

        $this->assertSame(['d.jpg', 'a.jpg', 'c.jpg', 'b.jpg', 'e.jpg'], $this->names($product->file('gallery')));
        $this->assertSame([1, 2, 3, 4, 5], $this->order($product->file('gallery')));
    }

    public function test_an_invalid_position_is_rejected(): void
    {
        $product = Product::create(['name' => 'Laptop']);
        $product->file('gallery')->add($this->image());

        $this->expectException(InvalidArgumentException::class);
        $product->file('gallery')->add($this->image(), position: 3);
    }

    public function test_the_file_limit_counts_every_file(): void
    {
        $product = Product::create(['name' => 'Laptop']);
        $product->file('gallery')->addMany([$this->image(), $this->image(), $this->image(), $this->image()]);
        $product->file('gallery')->disable();

        try {
            $product->file('gallery')->addMany([$this->image(), $this->image()]);
            $this->fail('The limit ignored inactive files.');
        } catch (ValidationException $e) {
            $this->assertSame('The gallery may not have more than 5 files.', $e->errors()['gallery'][0]);
        }

        $this->assertSame(4, $product->file('gallery')->count());
        $this->assertSame(4, Upload::query()->count(), 'Nothing was stored for the rejected batch.');
    }

    public function test_set_replaces_and_clear_empties(): void
    {
        $product = Product::create(['name' => 'Laptop']);
        $product->file('gallery')->addMany([$this->image('a.jpg'), $this->image('b.jpg')]);

        $files = $product->file('gallery')->set([$this->image('c.jpg')]);

        $this->assertCount(1, $files);
        $this->assertSame(['c.jpg'], $this->names($product->file('gallery')));
        $this->assertSame(1, Upload::query()->count());

        $product->file('gallery')->set([]);
        $this->assertFalse($product->file('gallery')->exists());

        $product->file('gallery')->add($this->image());
        $product->file('gallery')->clear();
        $this->assertSame(0, File::query()->count());
    }

    public function test_an_invalid_batch_changes_nothing(): void
    {
        $product = Product::create(['name' => 'Laptop']);
        $product->file('gallery')->add($this->image('a.jpg'));

        try {
            $product->file('gallery')->set([$this->image('b.jpg'), $this->pdf()]);
            $this->fail('The PDF was accepted.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('gallery.1', $e->errors());
        }

        $this->assertSame(['a.jpg'], $this->names($product->file('gallery')));
        $this->assertSame(1, Upload::query()->count());
    }

    public function test_find_uses_attachment_ids_of_this_fileable_only(): void
    {
        $product = Product::create(['name' => 'Laptop']);
        $other = Product::create(['name' => 'Phone']);
        $file = $product->file('gallery')->add($this->image());
        $foreign = $other->file('gallery')->add($this->image());
        $attachment = $product->file('attachments')->add($this->text());

        $this->assertSame($file->id, $product->file('gallery')->find($file->id)?->id);
        $this->assertSame($file->id, $product->file('gallery')->find((string) $file->id)?->id);
        $this->assertNull($product->file('gallery')->find($foreign->id));
        $this->assertNull($product->file('gallery')->find($attachment->id));
        $this->assertNull($product->file('gallery')->find($file->upload_id + 100));

        $this->expectException(ModelNotFoundException::class);
        $product->file('gallery')->findOrFail($foreign->id);
    }

    public function test_activation_per_file_and_in_bulk(): void
    {
        $product = Product::create(['name' => 'Laptop']);
        $files = $product->file('gallery')->addMany([$this->image('a.jpg'), $this->image('b.jpg'), $this->image('c.jpg')]);

        $product->file('gallery')->findOrFail($files[1]->id)->disable();

        $this->assertSame(['a.jpg', 'c.jpg'], $this->names($product->file('gallery')->active()));
        $this->assertSame(['b.jpg'], $this->names($product->file('gallery')->inactive()));
        $this->assertSame([1, 2, 3], $this->order($product->file('gallery')), 'Disabling keeps the position.');
        $this->assertNull($product->file('gallery')->active()->at(2));

        $product->file('gallery')->disable();
        $this->assertSame(0, $product->file('gallery')->active()->count());

        $product->file('gallery')->enable();
        $this->assertSame(3, $product->file('gallery')->active()->count());

        $added = $product->file('gallery')->add($this->image('d.jpg'));
        $this->assertTrue($added->is_active);
    }

    public function test_one_upload_can_be_active_for_one_owner_and_inactive_for_another(): void
    {
        $upload = upload($this->image());
        $first = Product::create(['name' => 'One']);
        $second = Product::create(['name' => 'Two']);

        $first->file('gallery')->add($upload)->disable();
        $second->file('gallery')->add($upload);

        $this->assertFalse($first->file('gallery')->first()?->is_active);
        $this->assertTrue($second->file('gallery')->first()?->is_active);
    }

    public function test_views_are_read_only_and_do_not_leak(): void
    {
        $product = Product::create(['name' => 'Laptop']);
        $product->file('gallery')->addMany([$this->image(), $this->image()]);
        $product->file('gallery')->first()?->disable();

        $gallery = $product->file('gallery');
        $active = $gallery->active();

        $this->assertSame(2, $gallery->count(), 'The fileable is not filtered by its views.');
        $this->assertSame(1, $active->count());
        $this->assertSame(1, $active->inactive()->count(), 'The last activation filter wins.');
        $this->assertSame(1, $active->count(), 'Chaining returns a new view.');

        $this->expectException(LogicException::class);
        $active->disable();
    }

    public function test_reorder_takes_every_id_once(): void
    {
        $product = Product::create(['name' => 'Laptop']);
        $files = $product->file('gallery')->addMany([$this->image('a.jpg'), $this->image('b.jpg'), $this->image('c.jpg')]);
        [$a, $b, $c] = [$files[0]->id, $files[1]->id, $files[2]->id];

        $product->file('gallery')->reorder([$c, (string) $a, $b]);
        $this->assertSame(['c.jpg', 'a.jpg', 'b.jpg'], $this->names($product->file('gallery')));
        $this->assertSame([1, 2, 3], $this->order($product->file('gallery')));

        $other = Product::create(['name' => 'Phone'])->file('gallery')->add($this->image());

        foreach ([[$a, $b], [$a, $b, $b], [$a, $b, $other->id], [$a, $b, $c, $other->id], ['x', $a, $b]] as $invalid) {
            try {
                $product->file('gallery')->reorder($invalid);
                $this->fail('An invalid order was accepted.');
            } catch (InvalidArgumentException $e) {
                $this->assertSame(['c.jpg', 'a.jpg', 'b.jpg'], $this->names($product->file('gallery')));
            }
        }
    }

    public function test_moves(): void
    {
        $product = Product::create(['name' => 'Laptop']);
        $product->file('gallery')->addMany([$this->image('a.jpg'), $this->image('b.jpg'), $this->image('c.jpg'), $this->image('d.jpg')]);

        $c = $product->file('gallery')->at(3);
        $this->assertNotNull($c);

        $c->moveTo(1);
        $this->assertSame(['c.jpg', 'a.jpg', 'b.jpg', 'd.jpg'], $this->names($product->file('gallery')));
        $this->assertSame(1, $c->position);

        $c->moveDown();
        $this->assertSame(['a.jpg', 'c.jpg', 'b.jpg', 'd.jpg'], $this->names($product->file('gallery')));

        $c->moveToLast();
        $this->assertSame(['a.jpg', 'b.jpg', 'd.jpg', 'c.jpg'], $this->names($product->file('gallery')));

        $c->moveDown();
        $this->assertSame(4, $c->position, 'Moving down from the end changes nothing.');

        $c->moveUp();
        $this->assertSame(['a.jpg', 'b.jpg', 'c.jpg', 'd.jpg'], $this->names($product->file('gallery')));

        $c->moveToFirst();
        $c->moveUp();
        $this->assertSame(['c.jpg', 'a.jpg', 'b.jpg', 'd.jpg'], $this->names($product->file('gallery')));
        $this->assertSame([1, 2, 3, 4], $this->order($product->file('gallery')));

        $this->expectException(InvalidArgumentException::class);
        $c->moveTo(5);
    }

    public function test_moving_a_file_removed_since_it_was_read_changes_nothing(): void
    {
        $product = Product::create(['name' => 'Laptop', 'gallery' => [$this->image('a.jpg'), $this->image('b.jpg'), $this->image('c.jpg')]]);
        $stale = $product->file('gallery')->get()[1];
        Product::query()->findOrFail($product->id)->file('gallery')->findOrFail($stale->id)->remove();

        try {
            $stale->moveTo(1);
            $this->fail('A removed file was moved.');
        } catch (ModelNotFoundException $e) {
            $this->assertSame([$stale->id], $e->getIds());
        }

        $this->assertSame([1, 2], $product->file('gallery')->get()->pluck('position')->all());
        $this->assertSame(3, $product->file('gallery')->add($this->image('d.jpg'))->position);
    }

    public function test_removing_closes_the_gap(): void
    {
        $product = Product::create(['name' => 'Laptop']);
        $files = $product->file('gallery')->addMany([$this->image('a.jpg'), $this->image('b.jpg'), $this->image('c.jpg')]);

        $found = $product->file('gallery')->findOrFail($files[0]->id);
        $found->remove();

        $this->assertSame(['b.jpg', 'c.jpg'], $this->names($product->file('gallery')));
        $this->assertSame([1, 2], $this->order($product->file('gallery')));
        $this->assertFalse($found->exists);
        $this->assertNull(Upload::query()->find($files[0]->upload_id));
    }

    public function test_duplicates_are_refused_unless_allowed(): void
    {
        Product::$extra = [Definition::make('repeats')->multiple()->allowDuplicates()];
        $upload = upload($this->image());
        $product = Product::create(['name' => 'Laptop']);

        $product->file('gallery')->add($upload);

        try {
            $product->file('gallery')->add($upload);
            $this->fail('A duplicate was accepted.');
        } catch (ValidationException $e) {
            $this->assertSame('The gallery.0 already contains this file.', $e->errors()['gallery.0'][0]);
        }

        try {
            $product->file('gallery')->set([$upload, $upload]);
            $this->fail('A duplicate in one batch was accepted.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('gallery.1', $e->errors());
        }

        $product->file('repeats')->addMany([$upload, $upload]);
        $this->assertSame(2, $product->file('repeats')->count());
    }

    public function test_only_files_and_uploads_are_accepted(): void
    {
        $product = Product::create(['name' => 'Laptop']);

        $this->expectException(InvalidArgumentException::class);
        $product->file('attachments')->addMany(['/etc/passwd']); // @phpstan-ignore-line
    }

    public function test_a_mixed_fileable_shares_one_order_and_limits_each_type(): void
    {
        $product = Product::create(['name' => 'Laptop']);

        $product->file('media')->addMany([$this->image('a.jpg'), $this->pdf('b.pdf'), $this->image('c.jpg')]);

        $this->assertSame(['a.jpg', 'b.pdf', 'c.jpg'], $this->names($product->file('media')));
        $this->assertSame(['a.jpg', 'c.jpg'], $this->names($product->file('media')->images()));
        $this->assertSame(['b.pdf'], $this->names($product->file('media')->documents()));
        $this->assertSame('b.pdf', $product->file('media')->documents()->first()?->upload?->name);
        $this->assertSame(0, $product->file('media')->videos()->count());
        $this->assertSame(2, $product->file('media')->images()->active()->count());

        try {
            $product->file('media')->addMany([$this->image(), $this->image()]);
            $this->fail('The image limit was ignored.');
        } catch (ValidationException $e) {
            $this->assertSame('The media may not have more than 3 image files.', $e->errors()['media'][0]);
        }

        foreach ([$this->text(), $this->mp4Header()] as $unlisted) {
            try {
                $product->file('media')->add($unlisted);
                $this->fail('A type the mixed fileable does not list was accepted.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('media.0', $e->errors());
            }
        }
    }

    public function test_unrestricted_fileables_take_any_type(): void
    {
        $product = Product::create(['name' => 'Laptop']);

        $product->file('attachments')->addMany([$this->text(), $this->gzip(), $this->pdf(), $this->image()]);

        $this->assertSame(['document', 'archive', 'document', 'image'], $product->file('attachments')->get()->pluck('type')->all());
        $this->assertSame(1, $product->file('attachments')->archives()->count());
    }

    public function test_typed_fileables(): void
    {
        $product = Product::create(['name' => 'Laptop']);

        $product->file('archives')->add($this->gzip());
        $product->file('intro')->set($this->mp4Header());

        $this->assertSame(1, $product->file('archives')->count());
        $this->assertSame('video', $product->file('intro')->type);

        $this->expectException(ValidationException::class);
        $product->file('archives')->add($this->pdf());
    }
}
