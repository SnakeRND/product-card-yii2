<?php

declare(strict_types=1);

namespace App\Cart\Domain\Model;

enum DeliveryMethod: string
{
    case Standard = 'standard';
    case Express = 'express';
}
