<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Exceptions;

class SkyPayException extends \Exception
{
    protected array $context = [];

    public function __construct(string $message, int $code = 0, ?\Throwable $previous = null, array $context = [])
    {
        parent::__construct($message, $code, $previous);
        $this->context = $context;
    }

    public function getContext(): array
    {
        return $this->context;
    }

    public function withContext(array $context): self
    {
        return new self(
            $this->getMessage(),
            $this->getCode(),
            $this->getPrevious(),
            array_merge($this->context, $context)
        );
    }
}