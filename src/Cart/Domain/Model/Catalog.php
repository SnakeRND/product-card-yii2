<?php

declare(strict_types=1);

namespace App\Cart\Domain\Model;

final readonly class Catalog
{
    public function __construct(
        public array $products,
        public array $categories,
        public array $promoCodes,
        public array $sellers,
        public string $deliverySellerId,
        public int $standardDeliveryPrice,
        public int $expressDeliveryPrice,
        public int $rewardThreshold,
        public string $giftName,
    ) {
    }

    public function product(string $id): ?Product
    {
        return $this->products[$id] ?? null;
    }
}
