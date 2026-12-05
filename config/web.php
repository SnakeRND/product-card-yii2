<?php

declare(strict_types=1);

use App\Cart\Application\Contracts\CatalogRepository;
use App\Cart\Infrastructure\Persistence\JsonCatalogRepository;
use App\Cart\Presentation\Http\Api\V2\ApiErrorHandler;
use App\Cart\Presentation\Http\Api\V2\Controllers\CartController;
use yii\web\JsonParser;
use yii\web\Response;

return [
    'id' => 'cart-api',
    'basePath' => dirname(__DIR__),
    'timeZone' => 'Europe/Moscow',
    'controllerMap' => ['cart' => CartController::class],
    'container' => [
        'singletons' => [
            CatalogRepository::class => static fn (): CatalogRepository => new JsonCatalogRepository(
                dirname(__DIR__) . '/src/Cart/resources/catalog.json',
            ),
        ],
    ],
    'components' => [
        'errorHandler' => ['class' => ApiErrorHandler::class],
        'request' => [
            'enableCookieValidation' => false,
            'parsers' => [
                'application/json' => [
                    'class' => JsonParser::class,
                    'asArray' => false,
                ],
            ],
        ],
        'response' => ['format' => Response::FORMAT_JSON],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'enableStrictParsing' => true,
            'rules' => [
                'api/v2/cart/calculate' => 'cart/calculate',
                'api/v2/cart/catalog' => 'cart/catalog',
            ],
        ],
    ],
];
