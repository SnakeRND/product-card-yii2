<?php

declare(strict_types=1);

namespace App\Cart\Presentation\Http\Api\V2\Controllers;

use App\Cart\Application\Queries\CalculateCart\CalculateCartQueryHandler;
use App\Cart\Application\Queries\GetCartCatalog\GetCartCatalogQueryHandler;
use App\Cart\Domain\Model\Product;
use App\Cart\Presentation\Http\Api\V2\CartRequest;
use App\Cart\Presentation\Http\Api\V2\Schema\CartQuoteSchema;
use DateTimeImmutable;
use yii\base\Module;
use yii\filters\VerbFilter;
use yii\web\Controller;

final class CartController extends Controller
{
    public $enableCsrfValidation = false;

    public function __construct(
        string $id,
        Module $module,
        private readonly CartRequest $cartRequest,
        private readonly CalculateCartQueryHandler $calculateCart,
        private readonly GetCartCatalogQueryHandler $getCatalog,
        private readonly CartQuoteSchema $quoteSchema,
        array $config = [],
    ) {
        parent::__construct($id, $module, $config);
    }

    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['calculate' => ['POST'], 'catalog' => ['GET']],
            ],
        ];
    }

    public function actionCalculate(): array
    {
        $query = $this->cartRequest->parse($this->request);

        return $this->quoteSchema->format(($this->calculateCart)($query, new DateTimeImmutable()));
    }

    public function actionCatalog(): array
    {
        $catalog = ($this->getCatalog)();

        return [
            'products' => array_values(array_map(static fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'unit_price' => $product->unitPrice,
                'seller_name' => $catalog->sellers[$product->sellerId],
            ], $catalog->products)),
            'reward_threshold' => $catalog->rewardThreshold,
            'gift' => $catalog->giftName,
            'delivery_prices' => [
                'standard' => $catalog->standardDeliveryPrice,
                'express' => $catalog->expressDeliveryPrice,
            ],
        ];
    }
}
