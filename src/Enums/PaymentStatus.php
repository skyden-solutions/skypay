<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Enums;

enum PaymentStatus: string
{
    case PENDING = 'pending';
    case PAID = 'paid';
    case FAILED = 'failed';
    case CANCELLED = 'cancelled';
    case EXPIRED = 'expired';

    /**
     * Retourne tous les statuts sous forme de liste.
     */
    public static function all(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Vérifie si le statut est terminal (plus d'évolution possible).
     */
    public function isTerminal(): bool
    {
        return in_array($this, [
            self::PAID,
            self::FAILED,
            self::CANCELLED,
            self::EXPIRED,
        ], true);
    }

    /**
     * Vérifie si le paiement est réussi.
     */
    public function isSuccessful(): bool
    {
        return $this === self::PAID;
    }

    /**
     * Vérifie si le paiement est en attente.
     */
    public function isPending(): bool
    {
        return $this === self::PENDING;
    }
}