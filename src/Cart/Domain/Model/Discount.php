<?php

declare(strict_types=1);

namespace App\Cart\Domain\Model;

final readonly class Discount
{
    public function __construct(
        public int $percent,
        private string $startsOn,
        private string $endsOn,
        public int $minimumSubtotal = 0,
    ) {
    }

    public function isActiveOn(string $date): bool
    {
        return $this->startsOn <= $date && $date <= $this->endsOn;
    }
}
