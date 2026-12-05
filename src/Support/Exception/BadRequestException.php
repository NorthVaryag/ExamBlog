<?php

declare(strict_types=1);

namespace App\Support\Exception;

final class BadRequestException extends HttpException
{
    public function __construct(string $message = 'Некорректный запрос.')
    {
        parent::__construct(400, $message);
    }
}
