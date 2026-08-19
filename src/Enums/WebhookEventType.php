<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Enums;

enum WebhookEventType: string
{
    case PAYMENT_PENDING = 'payment.pending';
    case PAYMENT_SUCCEEDED = 'payment.succeeded';
    case PAYMENT_FAILED = 'payment.failed';
    case PAYMENT_CANCELLED = 'payment.cancelled';
    case PAYMENT_EXPIRED = 'payment.expired';

    /**
     * Retourne le PaymentStatus correspondant.
     */
    public function toPaymentStatus(): PaymentStatus
    {
        return match ($this) {
            self::PAYMENT_PENDING => PaymentStatus::PENDING,
            self::PAYMENT_SUCCEEDED => PaymentStatus::PAID,
            self::PAYMENT_FAILED => PaymentStatus::FAILED,
            self::PAYMENT_CANCELLED => PaymentStatus::CANCELLED,
            self::PAYMENT_EXPIRED => PaymentStatus::EXPIRED,
        };
    }
}