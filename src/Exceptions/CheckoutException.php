<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Exceptions;

class CheckoutException extends SkyPayException
{
    public static function productNotFound(string $slug): self
    {
        return new self(
            sprintf('Produit non trouvé : %s', $slug),
            404,
            null,
            ['product_slug' => $slug]
        );
    }

    public static function providerError(string $message, array $context = []): self
    {
        return new self(
            sprintf('Erreur du provider de paiement : %s', $message),
            502,
            null,
            $context
        );
    }

    public static function invalidRequest(string $message, array $context = []): self
    {
        return new self(
            sprintf('Requête invalide : %s', $message),
            400,
            null,
            $context
        );
    }
}