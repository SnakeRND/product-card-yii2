<?php

declare(strict_types=1);

namespace App\Cart\Domain\Model;

final readonly class Category
{
    public function __construct(
        public ?string $parentId,
        public bool $visible,
        public ?Discount $promotion,
    ) {
    }
}
