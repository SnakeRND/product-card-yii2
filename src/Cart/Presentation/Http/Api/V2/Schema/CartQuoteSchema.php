<?php

declare(strict_types=1);

namespace App\Cart\Presentation\Http\Api\V2\Schema;

use App\Cart\Domain\Model\CartQuote;
use App\Cart\Domain\Model\Payment;
use App\Cart\Domain\Model\QuotedLine;

final class CartQuoteSchema
{
    public function format(CartQuote $quote): array
    {
        return [
            'currency' => 'RUB',
            'lines' => array_map(static fn (QuotedLine $line): array => [
                'product_id' => $line->product->id,
                'name' => $line->product->name,
                'seller_id' => $line->product->sellerId,
                'quantity' => $line->quantity,
                'unit_price' => $line->product->unitPrice,
                'original_subtotal' => $line->originalSubtotal(),
                'category_discount_percent' => $line->categoryDiscount,
                'subtotal' => $line->subtotal,
                'discount' => $line->originalSubtotal() - $line->subtotal,
            ], $quote->lines),
            'registered_discount_percent' => $quote->registeredDiscount,
            'promo' => [
                'status' => $quote->promoStatus,
                'discount_percent' => $quote->promoDiscount,
                'minimum_subtotal' => $quote->promoMinimumSubtotal,
            ],
            'subtotal' => $quote->subtotal,
            'delivery' => [
                'method' => $quote->deliveryMethod->value,
                'price' => $quote->deliveryPrice,
            ],
            'gift' => $quote->gift,
            'payments' => array_map(static fn (Payment $payment): array => [
                'seller_id' => $payment->sellerId,
                'seller_name' => $payment->sellerName,
                'amount' => $payment->amount,
            ], $quote->payments),
            'total' => $quote->total(),
        ];
    }
}
