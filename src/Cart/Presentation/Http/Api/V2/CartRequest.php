<?php

declare(strict_types=1);

namespace App\Cart\Presentation\Http\Api\V2;

use App\Cart\Application\Exception\InvalidCartInput;
use App\Cart\Application\Queries\CalculateCart\CalculateCartQuery;
use stdClass;
use yii\web\BadRequestHttpException;
use yii\web\Request;

final class CartRequest
{
    public function parse(Request $request): CalculateCartQuery
    {
        $mediaType = strtolower(trim(explode(';', $request->getContentType() ?? '', 2)[0]));
        if ($mediaType !== 'application/json') {
            throw new BadRequestHttpException('Ожидается Content-Type: application/json.');
        }

        $body = $request->getBodyParams();
        if (!$body instanceof stdClass) {
            throw new BadRequestHttpException('Тело запроса должно быть JSON-объектом.');
        }

        $items = $body->items ?? null;
        $registered = $body->registered ?? false;
        $delivery = $body->delivery_method ?? null;
        $promoCode = $body->promo_code ?? null;
        $errors = [];

        if (!is_array($items) || $items === [] || count($items) > 100) {
            $errors['items'] = 'Укажите от 1 до 100 позиций.';
        } else {
            foreach ($items as $index => $item) {
                if (!$item instanceof stdClass) {
                    $errors["items.$index"] = 'Позиция должна быть JSON-объектом.';
                    continue;
                }

                $productId = $item->product_id ?? null;
                if (!is_string($productId) || !preg_match('/\A[a-z0-9][a-z0-9-]{0,63}\z/', $productId)) {
                    $errors["items.$index.product_id"] = 'Укажите идентификатор товара.';
                }

                $quantity = $item->quantity ?? null;
                if (!is_int($quantity) || $quantity < 1 || $quantity > 99) {
                    $errors["items.$index.quantity"] = 'Количество должно быть целым числом от 1 до 99.';
                }
            }
        }

        if (!is_bool($registered) || (property_exists($body, 'registered') && $body->registered === null)) {
            $errors['registered'] = 'Укажите true или false.';
        }

        if (!in_array($delivery, ['standard', 'express'], true)) {
            $errors['delivery_method'] = 'Выберите standard или express.';
        }

        if ($promoCode !== null && (!is_string($promoCode) || strlen($promoCode) > 64)) {
            $errors['promo_code'] = 'Ожидается строка до 64 байт.';
        }

        if ($errors !== []) {
            throw new InvalidCartInput($errors);
        }

        $normalizedPromo = $promoCode === null ? '' : strtoupper(trim($promoCode));

        return new CalculateCartQuery(
            array_map(static fn (stdClass $item): array => [$item->product_id, $item->quantity], $items),
            $registered,
            $normalizedPromo === '' ? null : $normalizedPromo,
            $delivery,
        );
    }
}
