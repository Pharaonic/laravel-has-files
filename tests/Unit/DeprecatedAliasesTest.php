<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Tests\Unit;

use Pharaonic\Laravel\Files\Concerns;
use Pharaonic\Laravel\Files\Definitions\AbstractFile;
use Pharaonic\Laravel\Files\Fileables\MultipleFiles;
use Pharaonic\Laravel\Files\Tests\TestCase;

/**
 * The traits moved to Concerns in 6.1.0; their 6.0 names stay as aliases.
 */
class DeprecatedAliasesTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public function aliases(): array
    {
        return [
            'ChecksFiles' => ['Pharaonic\Laravel\Files\Definitions\Concerns\ChecksFiles', Concerns\CanCheckFiles::class],
            'ConfiguresCardinality' => ['Pharaonic\Laravel\Files\Definitions\Concerns\ConfiguresCardinality', Concerns\HasCardinalitySettings::class],
            'ConfiguresLifecycle' => ['Pharaonic\Laravel\Files\Definitions\Concerns\ConfiguresLifecycle', Concerns\HasLifecycleSettings::class],
            'ConfiguresStorage' => ['Pharaonic\Laravel\Files\Definitions\Concerns\ConfiguresStorage', Concerns\HasStorageSettings::class],
            'ConfiguresValidation' => ['Pharaonic\Laravel\Files\Definitions\Concerns\ConfiguresValidation', Concerns\HasValidationSettings::class],
            'FiltersFiles' => ['Pharaonic\Laravel\Files\Fileables\Concerns\FiltersFiles', Concerns\Filterable::class],
        ];
    }

    /**
     * @dataProvider aliases
     */
    public function test_the_old_trait_name_is_the_new_trait(string $old, string $new): void
    {
        $this->assertTrue(trait_exists($old), $old.' no longer loads.');
        $this->assertSame($new, (new \ReflectionClass($old))->getName());
    }

    public function test_the_classes_use_the_new_traits(): void
    {
        $this->assertContains(Concerns\HasStorageSettings::class, class_uses(AbstractFile::class));
        $this->assertContains(Concerns\Filterable::class, class_uses(MultipleFiles::class));
    }
}
