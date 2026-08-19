<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Exceptions;

class InvalidConfigurationException extends SkyPayException
{
    public static function missingApiKey(): self
    {
        return new self('La clé API Chariow n\'est pas configurée.', 500);
    }

    public static function missingWebhookSecret(): self
    {
        return new self('Le secret webhook Chariow n\'est pas configuré.', 500);
    }

    public static function invalidMode(string $mode): self
    {
        return new self(
            sprintf('Mode invalide : %s. Utilisez "sandbox" ou "live".', $mode),
            500
        );
    }
}