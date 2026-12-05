<?php

declare(strict_types=1);

namespace App\Cart\Domain\Model;

final readonly class Payment
{
    public function __construct(
        public string $sellerId,
        public string $sellerName,
        public int $amount,
    ) {
    }
}
