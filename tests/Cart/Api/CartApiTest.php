<?php

declare(strict_types=1);

namespace Tests\Cart\Api;

use App\Cart\Application\Exception\InvalidCartInput;
use PHPUnit\Framework\Attributes\BackupGlobals;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yii;
use yii\di\Container;
use yii\web\Application;
use yii\web\BadRequestHttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\Response;

#[BackupGlobals(true)]
final class CartApiTest extends TestCase
{
    protected function tearDown(): void
    {
        Yii::$app = null;
        Yii::$container = new Container();
    }

    public function testCatalogAndQuoteUseSameProducts(): void
    {
        $catalog = $this->request('GET', 'api/v2/cart/catalog');
        self::assertSame(200, $catalog->statusCode);
        self::assertSame(Response::FORMAT_JSON, $catalog->format);

        $product = $catalog->data['products'][0];
        $quote = $this->request('POST', 'api/v2/cart/calculate', json_encode([
            'items' => [['product_id' => $product['id'], 'quantity' => 2]],
            'delivery_method' => 'express',
        ], JSON_THROW_ON_ERROR));

        self::assertSame([$product['id']], array_column($quote->data['lines'], 'product_id'));
        self::assertSame(2 * $product['unit_price'], $quote->data['lines'][0]['original_subtotal']);
        self::assertSame($quote->data['total'], array_sum(array_column($quote->data['payments'], 'amount')));
    }

    #[DataProvider('invalidBodies')]
    public function testReportsFieldErrors(string $body, string $field): void
    {
        try {
            $this->request('POST', 'api/v2/cart/calculate', $body);
            self::fail('Expected invalid cart input.');
        } catch (InvalidCartInput $e) {
            self::assertArrayHasKey($field, $e->fields);
        }
    }

    public static function invalidBodies(): array
    {
        return [
            'empty items' => ['{"items":[],"delivery_method":"standard"}', 'items'],
            'non-list items' => ['{"items":{"0":{}},"delivery_method":"standard"}', 'items'],
            'string quantity' => [
                '{"items":[{"product_id":"shaker","quantity":"1"}],"delivery_method":"standard"}',
                'items.0.quantity',
            ],
            'unknown product' => [
                '{"items":[{"product_id":"unknown","quantity":1}],"delivery_method":"standard"}',
                'items.0.product_id',
            ],
            'duplicate product' => [
                '{"items":[{"product_id":"shaker","quantity":1},{"product_id":"shaker","quantity":1}],"delivery_method":"standard"}',
                'items.1.product_id',
            ],
        ];
    }

    public function testMalformedJsonIsBadRequest(): void
    {
        $this->expectException(BadRequestHttpException::class);
        $this->request('POST', 'api/v2/cart/calculate', '{');
    }

    public function testMethodGuard(): void
    {
        $this->expectException(MethodNotAllowedHttpException::class);
        $this->request('GET', 'api/v2/cart/calculate');
    }

    private function request(string $method, string $path, string $body = ''): Response
    {
        $_SERVER['REQUEST_METHOD'] = $method;
        $_SERVER['CONTENT_TYPE'] = 'application/json';
        $app = new Application(require dirname(__DIR__, 3) . '/config/web.php');
        $app->request->setPathInfo($path);
        $app->request->setRawBody($body);

        return $app->handleRequest($app->request);
    }
}
