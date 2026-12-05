<?php

declare(strict_types=1);

namespace App\Cart\Presentation\Http\Api\V2;

use App\Cart\Application\Exception\InvalidCartInput;
use yii\web\ErrorHandler;
use yii\web\HttpException;
use yii\web\UnprocessableEntityHttpException;

final class ApiErrorHandler extends ErrorHandler
{
    protected function renderException($exception): void
    {
        if ($exception instanceof InvalidCartInput) {
            $exception = new UnprocessableEntityHttpException($exception->getMessage(), 0, $exception);
        }

        parent::renderException($exception);
    }

    protected function convertExceptionToArray($exception): array
    {
        $status = $exception instanceof HttpException ? $exception->statusCode : 500;
        $errors = [];
        $previous = $exception->getPrevious();

        if ($previous instanceof InvalidCartInput) {
            foreach ($previous->fields as $name => $message) {
                $errors[] = ['name' => $name, 'message' => $message, 'source' => 'body'];
            }
        }

        return [
            'title' => match ($status) {
                400 => 'Некорректный запрос',
                404 => 'Маршрут не найден',
                405 => 'Метод не поддерживается',
                422 => 'Некорректные данные корзины',
                default => 'Ошибка сервиса',
            },
            'message' => $status >= 500 ? 'Не удалось обработать запрос.' : $exception->getMessage(),
            'errors' => $errors,
        ];
    }
}
