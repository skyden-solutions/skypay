<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Enums;

enum PaymentProvider: string
{
    case CHARIOW = 'chariow';
    // Futurs providers : STRIPE = 'stripe', PAWAPAY = 'pawapay', etc.

    /**
     * Retourne tous les providers sous forme de liste.
     */
    public static function all(): array
    {
        return array_column(self::cases(), 'value');
    }
}