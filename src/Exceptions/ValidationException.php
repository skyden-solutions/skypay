<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Exceptions;

class ValidationException extends SkyPayException
{
    protected array $errors = [];

    public function __construct(string $message, array $errors = [], int $code = 400, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
        $this->errors = $errors;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}