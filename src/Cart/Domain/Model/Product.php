<?php

declare(strict_types=1);

namespace App\Cart\Domain\Model;

final readonly class Product
{
    public function __construct(
        public string $id,
        public string $name,
        public int $unitPrice,
        public string $sellerId,
        public array $categoryIds,
    ) {
    }
}
