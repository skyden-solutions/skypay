<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Payment;

use Skyden\SkyPay\Contracts\PaymentProviderInterface;
use Skyden\SkyPay\Exceptions\PaymentException;
use Skyden\SkyPay\Repositories\PaymentSessionRepositoryInterface;

final class PaymentManager
{
    public function __construct(
        private readonly PaymentProviderInterface $provider,
        private readonly PaymentSessionRepositoryInterface $sessionRepository,
    ) {}

    /**
     * Récupère le statut d'un paiement à partir de l'ID provider.
     */
    public function status(string $providerPaymentId): Payment
    {
        // 1. Vérifier si la session existe
        $session = $this->sessionRepository->findByProviderPaymentId($providerPaymentId);
        if ($session === null) {
            throw PaymentException::sessionNotFound($providerPaymentId);
        }

        // 2. Appeler le provider pour obtenir les informations actualisées
        try {
            $payment = $this->provider->getPayment($providerPaymentId);
        } catch (\Exception $e) {
            throw PaymentException::providerError(
                $e->getMessage(),
                ['provider_payment_id' => $providerPaymentId]
            );
        }

        // 3. Mettre à jour la session en BDD
        $this->sessionRepository->updateStatus(
            $session->getReference(),
            $payment->getStatus()
        );

        return $payment;
    }

    /**
     * Récupère un paiement à partir d'une référence SkyPay.
     */
    public function statusByReference(string $reference): Payment
    {
        $session = $this->sessionRepository->findByReference($reference);
        if ($session === null) {
            throw PaymentException::sessionNotFound($reference);
        }

        return $this->status($session->getProviderPaymentId());
    }

    /**
     * Récupère un paiement à partir de son ID SkyPay.
     */
    public function statusById(string $id): Payment
    {
        $session = $this->sessionRepository->findById($id);
        if ($session === null) {
            throw PaymentException::sessionNotFound($id);
        }

        return $this->status($session->getProviderPaymentId());
    }
}