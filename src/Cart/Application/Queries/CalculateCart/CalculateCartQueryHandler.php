<?php

declare(strict_types=1);

namespace App\Cart\Application\Queries\CalculateCart;

use App\Cart\Application\Contracts\CatalogRepository;
use App\Cart\Application\Exception\InvalidCartInput;
use App\Cart\Domain\Model\CartQuote;
use App\Cart\Domain\Model\DeliveryMethod;
use App\Cart\Domain\Service\CartCalculator;
use DateTimeImmutable;

final readonly class CalculateCartQueryHandler
{
    public function __construct(
        private CatalogRepository $catalogRepository,
        private CartCalculator $calculator,
    ) {
    }

    public function __invoke(CalculateCartQuery $query, DateTimeImmutable $now): CartQuote
    {
        $catalog = $this->catalogRepository->get();
        $quantities = [];
        $errors = [];

        foreach ($query->items as $index => [$id, $quantity]) {
            if ($catalog->product($id) === null) {
                $errors["items.$index.product_id"] = 'Товар отсутствует в каталоге.';
            } elseif (isset($quantities[$id])) {
                $errors["items.$index.product_id"] = 'Товар уже есть в корзине.';
            } else {
                $quantities[$id] = $quantity;
            }
        }

        if ($errors !== []) {
            throw new InvalidCartInput($errors);
        }

        return $this->calculator->calculate(
            $catalog,
            $quantities,
            $query->registered,
            $query->promoCode,
            DeliveryMethod::from($query->deliveryMethod),
            $now,
        );
    }
}
