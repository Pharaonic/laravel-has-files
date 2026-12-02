<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Tests\Unit;

use Pharaonic\Laravel\Files\Tests\TestCase;

class MimeSniffTest extends TestCase
{
    public function test_fixtures_are_sniffed_by_content(): void
    {
        $this->assertSame('application/pdf', $this->pdf()->getMimeType());
        $this->assertSame('text/plain', $this->text()->getMimeType());
        $this->assertContains($this->gzip()->getMimeType(), ['application/gzip', 'application/x-gzip']);
        $this->assertSame('video/mp4', $this->mp4Header()->getMimeType());
        $this->assertSame('image/jpeg', $this->image()->getMimeType());
    }
}
