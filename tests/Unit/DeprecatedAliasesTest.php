<?php

declare(strict_types=1);

use Pharaonic\Laravel\Files\Concerns;
use Pharaonic\Laravel\Files\Definitions\AbstractFile;
use Pharaonic\Laravel\Files\Fileables\MultipleFiles;

/*
 * The traits moved to Concerns in 10.1.0; their 10.0 names stay as aliases.
 */

test('the old trait name is the new trait', function (string $old, string $new) {
    $this->assertTrue(trait_exists($old), $old.' no longer loads.');
    $this->assertSame($new, (new ReflectionClass($old))->getName());
})->with([
    'ChecksFiles' => ['Pharaonic\Laravel\Files\Definitions\Concerns\ChecksFiles', Concerns\CanCheckFiles::class],
    'ConfiguresCardinality' => ['Pharaonic\Laravel\Files\Definitions\Concerns\ConfiguresCardinality', Concerns\HasCardinalitySettings::class],
    'ConfiguresLifecycle' => ['Pharaonic\Laravel\Files\Definitions\Concerns\ConfiguresLifecycle', Concerns\HasLifecycleSettings::class],
    'ConfiguresStorage' => ['Pharaonic\Laravel\Files\Definitions\Concerns\ConfiguresStorage', Concerns\HasStorageSettings::class],
    'ConfiguresValidation' => ['Pharaonic\Laravel\Files\Definitions\Concerns\ConfiguresValidation', Concerns\HasValidationSettings::class],
    'FiltersFiles' => ['Pharaonic\Laravel\Files\Fileables\Concerns\FiltersFiles', Concerns\Filterable::class],
]);

test('the classes use the new traits', function () {
    $this->assertContains(Concerns\HasStorageSettings::class, class_uses(AbstractFile::class));
    $this->assertContains(Concerns\Filterable::class, class_uses(MultipleFiles::class));
});
