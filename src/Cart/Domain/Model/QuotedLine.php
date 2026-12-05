<?php

declare(strict_types=1);

namespace App\Cart\Domain\Model;

final readonly class QuotedLine
{
    public function __construct(
        public Product $product,
        public int $quantity,
        public int $categoryDiscount,
        public int $subtotal,
    ) {
    }

    public function originalSubtotal(): int
    {
        return $this->product->unitPrice * $this->quantity;
    }
}
