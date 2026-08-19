<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Exceptions;

class PaymentException extends SkyPayException
{
    public static function sessionNotFound(string $reference): self
    {
        return new self(
            sprintf('Session de paiement non trouvée : %s', $reference),
            404,
            null,
            ['reference' => $reference]
        );
    }

    public static function invalidStatus(string $status): self
    {
        return new self(
            sprintf('Statut de paiement invalide : %s', $status),
            400,
            null,
            ['status' => $status]
        );
    }
}