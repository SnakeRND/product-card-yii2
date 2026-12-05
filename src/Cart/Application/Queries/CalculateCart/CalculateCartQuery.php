<?php

declare(strict_types=1);

namespace App\Cart\Application\Queries\CalculateCart;

final readonly class CalculateCartQuery
{
    public function __construct(
        public array $items,
        public bool $registered,
        public ?string $promoCode,
        public string $deliveryMethod,
    ) {
    }
}
