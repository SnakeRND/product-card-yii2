<?php

declare(strict_types=1);

namespace App\Cart\Application\Queries\GetCartCatalog;

use App\Cart\Application\Contracts\CatalogRepository;
use App\Cart\Domain\Model\Catalog;

final readonly class GetCartCatalogQueryHandler
{
    public function __construct(private CatalogRepository $catalogRepository)
    {
    }

    public function __invoke(): Catalog
    {
        return $this->catalogRepository->get();
    }
}
