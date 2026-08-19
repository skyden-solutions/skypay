<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Exceptions;

class ProviderException extends SkyPayException
{
    public static function unknownStatus(string $status, string $provider): self
    {
        return new self(
            sprintf('Statut inconnu du provider %s : %s', $provider, $status),
            500,
            null,
            ['provider' => $provider, 'status' => $status]
        );
    }

    public static function apiError(string $message, int $code, array $context = []): self
    {
        return new self(
            sprintf('Erreur API du provider : %s', $message),
            $code,
            null,
            $context
        );
    }

    public static function configurationError(string $message): self
    {
        return new self(
            sprintf('Erreur de configuration : %s', $message),
            500
        );
    }
}