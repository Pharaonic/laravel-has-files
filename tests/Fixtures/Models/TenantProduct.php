<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Tests\Fixtures\Models;

/**
 * A product on the `tenant` connection, whose files table lives there too.
 */
class TenantProduct extends Product
{
    /**
     * @var string
     */
    protected $connection = 'tenant';

    /**
     * @var string
     */
    protected $table = 'tenant_products';
}
