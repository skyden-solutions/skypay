<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Laravel\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Skyden\SkyPay\Payment\Payment;
use Skyden\SkyPay\Enums\PaymentStatus;

abstract class PaymentEvent
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Payment $payment,
        public readonly PaymentStatus $status,
    ) {}

    /**
     * Vérifie si le paiement est réussi.
     */
    public function isSuccessful(): bool
    {
        return $this->status === PaymentStatus::PAID;
    }

    /**
     * Vérifie si le paiement est en attente.
     */
    public function isPending(): bool
    {
        return $this->status === PaymentStatus::PENDING;
    }

    /**
     * Vérifie si le paiement a échoué.
     */
    public function isFailed(): bool
    {
        return $this->status === PaymentStatus::FAILED;
    }

    /**
     * Vérifie si le paiement a été annulé.
     */
    public function isCancelled(): bool
    {
        return $this->status === PaymentStatus::CANCELLED;
    }

    /**
     * Vérifie si le paiement a expiré.
     */
    public function isExpired(): bool
    {
        return $this->status === PaymentStatus::EXPIRED;
    }

    /**
     * Retourne la référence SkyPay du paiement.
     */
    public function getReference(): string
    {
        return $this->payment->getReference();
    }

    /**
     * Retourne l'ID du paiement chez le provider.
     */
    public function getProviderPaymentId(): string
    {
        return $this->payment->getProviderPaymentId();
    }

    /**
     * Retourne l'email du client.
     */
    public function getCustomerEmail(): string
    {
        return $this->payment->getCustomerEmail();
    }

    /**
     * Retourne les métadonnées du paiement.
     */
    public function getMetadata(): array
    {
        return $this->payment->getMetadata();
    }

    /**
     * Retourne le paiement.
     */
    public function getPayment(): Payment
    {
        return $this->payment;
    }
}