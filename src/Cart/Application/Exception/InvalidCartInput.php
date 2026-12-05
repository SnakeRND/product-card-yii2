<?php

declare(strict_types=1);

namespace App\Cart\Application\Exception;

use InvalidArgumentException;

final class InvalidCartInput extends InvalidArgumentException
{
    public function __construct(public readonly array $fields)
    {
        parent::__construct('Проверьте поля корзины.');
    }
}
