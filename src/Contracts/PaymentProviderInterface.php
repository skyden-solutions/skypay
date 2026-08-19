<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Contracts;

use Skyden\SkyPay\Checkout\CheckoutRequest;
use Skyden\SkyPay\Checkout\PaymentSession;
use Skyden\SkyPay\Payment\Payment;
use Skyden\SkyPay\Webhook\WebhookEvent;

interface PaymentProviderInterface
{
    /**
     * Crée une session de paiement auprès du provider.
     *
     * @throws \Skyden\SkyPay\Exceptions\ProviderException
     */
    public function createCheckout(CheckoutRequest $request): PaymentSession;

    /**
     * Récupère les informations d'un paiement existant.
     *
     * @throws \Skyden\SkyPay\Exceptions\ProviderException
     */
    public function getPayment(string $providerPaymentId): Payment;

    /**
     * Traite un webhook entrant et retourne un événement normalisé.
     *
     * @throws \Skyden\SkyPay\Exceptions\WebhookException
     */
    public function handleWebhook(array $payload, array $headers): WebhookEvent;

    /**
     * Retourne le nom du provider.
     */
    public function getName(): string;
}