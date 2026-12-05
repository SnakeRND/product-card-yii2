<?php

declare(strict_types=1);

namespace Tests\Cart\Domain;

use App\Cart\Domain\Model\Catalog;
use App\Cart\Domain\Model\Category;
use App\Cart\Domain\Model\DeliveryMethod;
use App\Cart\Domain\Model\Discount;
use App\Cart\Domain\Model\Product;
use App\Cart\Domain\Service\CartCalculator;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CartCalculatorTest extends TestCase
{
    #[DataProvider('categoryDates')]
    public function testChoosesLargestVisiblePromotionAcrossAncestors(string $instant, int $percent): void
    {
        $quote = (new CartCalculator())->calculate(
            $this->catalog(),
            ['protein' => 1],
            false,
            null,
            DeliveryMethod::Standard,
            new DateTimeImmutable($instant),
        );

        self::assertSame($percent, $quote->lines[0]->categoryDiscount);
    }

    public static function categoryDates(): array
    {
        return [
            'before first day in Moscow' => ['2026-12-04T20:59:59Z', 0],
            'start of Moscow sale' => ['2026-12-04T21:00:00Z', 15],
            'last second of Moscow sale' => ['2026-12-05T20:59:59Z', 15],
            'first second after sale' => ['2026-12-05T21:00:00Z', 0],
        ];
    }

    public function testAppliesDiscountsSequentiallyAndRoundsEachLineOnce(): void
    {
        $quote = (new CartCalculator())->calculate(
            $this->catalog(),
            ['protein' => 2, 'shaker' => 1],
            true,
            'START7',
            DeliveryMethod::Express,
            new DateTimeImmutable('2026-12-05T12:00:00+03:00'),
        );

        self::assertSame([3890, 549], array_column($quote->lines, 'subtotal'));
        self::assertSame('applied', $quote->promoStatus);
        self::assertSame(4439, $quote->subtotal);
        self::assertSame(5089, $quote->total());
        self::assertSame([4540, 549], array_column($quote->payments, 'amount'));
        self::assertNull($quote->gift);
    }

    #[DataProvider('promoScenarios')]
    public function testPromoUsesDiscountedSubtotalBeforeDelivery(
        ?string $promoCode,
        bool $registered,
        string $instant,
        string $status,
    ): void {
        $quote = (new CartCalculator())->calculate(
            $this->catalog(),
            ['protein' => 2],
            $registered,
            $promoCode,
            DeliveryMethod::Express,
            new DateTimeImmutable($instant),
        );

        self::assertSame($status, $quote->promoStatus);
        self::assertSame($status === 'minimum_not_met' ? 4403 : 0, $quote->promoMinimumSubtotal);
        self::assertSame($status === 'applied' ? 10 : 0, $quote->promoDiscount);
    }

    public static function promoScenarios(): array
    {
        $active = '2026-12-05T12:00:00+03:00';

        return [
            'equal to minimum' => ['POWER10', false, $active, 'applied'],
            'registered discount drops below minimum' => ['POWER10', true, $active, 'minimum_not_met'],
            'expired' => ['POWER10', false, '2026-12-06T00:00:00+03:00', 'inactive'],
            'unknown' => ['MISSING', false, $active, 'unknown'],
            'none' => [null, false, $active, 'not_provided'],
        ];
    }

    #[DataProvider('rewardScenarios')]
    public function testRewardAndShippingUseFinalSubtotal(
        DeliveryMethod $method,
        ?string $promo,
        int $delivery,
        ?string $gift,
    ): void {
        $quote = (new CartCalculator())->calculate(
            $this->catalog(),
            ['bundle' => 1],
            false,
            $promo,
            $method,
            new DateTimeImmutable('2026-12-05T12:00:00+03:00'),
        );

        self::assertSame($gift, $quote->gift);
        self::assertSame($delivery, $quote->deliveryPrice);
        self::assertSame([$delivery, $quote->subtotal], array_column($quote->payments, 'amount'));
        self::assertSame($quote->total(), array_sum(array_column($quote->payments, 'amount')));
    }

    public static function rewardScenarios(): array
    {
        return [
            'standard at exact threshold' => [DeliveryMethod::Standard, null, 0, 'Пробник'],
            'express at exact threshold' => [DeliveryMethod::Express, null, 650, 'Пробник'],
            'promo drops below threshold' => [DeliveryMethod::Standard, 'START7', 350, null],
        ];
    }

    private function catalog(): Catalog
    {
        return new Catalog(
            [
                'protein' => new Product('protein', 'Протеин', 2590, 'nutrition', ['leaf', 'alternate']),
                'shaker' => new Product('shaker', 'Шейкер', 690, 'merch', ['alternate']),
                'bundle' => new Product('bundle', 'Набор', 4500, 'merch', []),
            ],
            [
                'root' => new Category(null, true, new Discount(15, '2026-12-05', '2026-12-05')),
                'hidden' => new Category('root', false, new Discount(90, '2026-12-05', '2026-12-05')),
                'leaf' => new Category('hidden', true, null),
                'alternate' => new Category(null, true, new Discount(10, '2026-12-05', '2026-12-05')),
            ],
            [
                'START7' => new Discount(7, '2026-12-05', '2026-12-05'),
                'POWER10' => new Discount(10, '2026-12-05', '2026-12-05', 4403),
            ],
            ['nutrition' => 'Питание', 'merch' => 'Мерч'],
            'nutrition',
            350,
            650,
            4500,
            'Пробник',
        );
    }
}
