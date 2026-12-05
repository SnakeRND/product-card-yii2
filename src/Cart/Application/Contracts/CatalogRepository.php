<?php

declare(strict_types=1);

namespace App\Cart\Application\Contracts;

use App\Cart\Domain\Model\Catalog;

interface CatalogRepository
{
    public function get(): Catalog;
}
