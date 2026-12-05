<?php

declare(strict_types=1);

namespace App\Cart\Domain\Model;

final readonly class CartQuote
{
    public function __construct(
        public array $lines,
        public int $registeredDiscount,
        public int $promoDiscount,
        public int $promoMinimumSubtotal,
        public string $promoStatus,
        public int $subtotal,
        public DeliveryMethod $deliveryMethod,
        public int $deliveryPrice,
        public ?string $gift,
        public array $paymentAmounts,
    ) {
    }

    public function total(): int
    {
        return $this->subtotal + $this->deliveryPrice;
    }
}
