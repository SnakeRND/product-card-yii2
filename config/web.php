<?php

declare(strict_types=1);

use yii\web\JsonParser;
use yii\web\Response;

return [
    'id' => 'cart-api',
    'basePath' => dirname(__DIR__),
    'timeZone' => 'Europe/Moscow',
    'components' => [
        'request' => [
            'enableCookieValidation' => false,
            'parsers' => ['application/json' => JsonParser::class],
        ],
        'response' => ['format' => Response::FORMAT_JSON],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'enableStrictParsing' => true,
        ],
    ],
];
