<?php

declare(strict_types=1);

test('fixtures are sniffed by content', function () {
    $this->assertSame('application/pdf', $this->pdf()->getMimeType());
    $this->assertSame('text/plain', $this->text()->getMimeType());
    $this->assertContains($this->gzip()->getMimeType(), ['application/gzip', 'application/x-gzip']);
    $this->assertSame('video/mp4', $this->mp4Header()->getMimeType());
    $this->assertSame('image/jpeg', $this->image()->getMimeType());
});
