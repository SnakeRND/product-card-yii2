<?php

declare(strict_types=1);

namespace App\Cart\Domain\Service;

use App\Cart\Domain\Model\CartQuote;
use App\Cart\Domain\Model\Catalog;
use App\Cart\Domain\Model\DeliveryMethod;
use App\Cart\Domain\Model\Payment;
use App\Cart\Domain\Model\Product;
use App\Cart\Domain\Model\QuotedLine;
use DateTimeImmutable;
use DateTimeZone;
use LogicException;

final class CartCalculator
{
    private const REGISTERED_DISCOUNT = 5;

    public function calculate(
        Catalog $catalog,
        array $quantities,
        bool $registered,
        ?string $promoCode,
        DeliveryMethod $deliveryMethod,
        DateTimeImmutable $now,
    ): CartQuote {
        $date = $now->setTimezone(new DateTimeZone('Europe/Moscow'))->format('Y-m-d');
        $registeredDiscount = $registered ? self::REGISTERED_DISCOUNT : 0;
        $beforePromo = 0;
        $products = [];
        $priceFactors = [];
        $categoryDiscounts = [];

        foreach ($quantities as $id => $quantity) {
            $product = $catalog->product((string) $id) ?? throw new LogicException('Unknown cart product.');
            $products[$id] = $product;
            $categoryDiscount = $this->categoryDiscount($catalog, $product, $date);
            $categoryDiscounts[$id] = $categoryDiscount;
            $factor = $product->unitPrice * $quantity * (100 - $categoryDiscount) * (100 - $registeredDiscount);
            $priceFactors[$id] = $factor;
            $beforePromo += $this->round($factor, 10000);
        }

        $promo = $promoCode === null ? null : ($catalog->promoCodes[$promoCode] ?? null);
        $promoStatus = match (true) {
            $promoCode === null => 'not_provided',
            $promo === null => 'unknown',
            !$promo->isActiveOn($date) => 'inactive',
            $beforePromo < $promo->minimumSubtotal => 'minimum_not_met',
            default => 'applied',
        };
        $promoDiscount = $promoStatus === 'applied' ? $promo->percent : 0;

        $lines = [];
        $subtotal = 0;
        $paymentAmounts = array_fill_keys(array_keys($catalog->sellers), 0);
        foreach ($quantities as $id => $quantity) {
            $product = $products[$id];
            $lineSubtotal = $this->round($priceFactors[$id] * (100 - $promoDiscount), 1000000);
            $lines[] = new QuotedLine($product, $quantity, $categoryDiscounts[$id], $lineSubtotal);
            $subtotal += $lineSubtotal;
            $paymentAmounts[$product->sellerId] += $lineSubtotal;
        }

        $hasReward = $subtotal >= $catalog->rewardThreshold;
        $deliveryPrice = match ($deliveryMethod) {
            DeliveryMethod::Express => $catalog->expressDeliveryPrice,
            DeliveryMethod::Standard => $hasReward ? 0 : $catalog->standardDeliveryPrice,
        };
        $paymentAmounts[$catalog->deliverySellerId] += $deliveryPrice;

        $payments = [];
        foreach ($catalog->sellers as $id => $name) {
            $payments[] = new Payment($id, $name, $paymentAmounts[$id]);
        }

        return new CartQuote(
            $lines,
            $registeredDiscount,
            $promoDiscount,
            $promoStatus === 'minimum_not_met' ? $promo->minimumSubtotal : 0,
            $promoStatus,
            $subtotal,
            $deliveryMethod,
            $deliveryPrice,
            $hasReward ? $catalog->giftName : null,
            $payments,
        );
    }

    private function categoryDiscount(Catalog $catalog, Product $product, string $date): int
    {
        $best = 0;
        $visited = [];

        foreach ($product->categoryIds as $categoryId) {
            while ($categoryId !== null && !isset($visited[$categoryId])) {
                $visited[$categoryId] = true;
                $category = $catalog->categories[$categoryId];
                $promotion = $category->promotion;

                if ($category->visible && $promotion?->isActiveOn($date)) {
                    $best = max($best, $promotion->percent);
                }

                $categoryId = $category->parentId;
            }
        }

        return $best;
    }

    private function round(int $amount, int $divisor): int
    {
        return intdiv($amount + intdiv($divisor, 2), $divisor);
    }
}
