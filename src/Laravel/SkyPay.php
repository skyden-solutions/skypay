<?php

declare(strict_types=1);

namespace Skyden\SkyPay;

use Skyden\SkyPay\Checkout\CheckoutManager;
use Skyden\SkyPay\Payment\PaymentManager;
use Skyden\SkyPay\Webhook\WebhookHandler;

/**
 * Point d'entrée principal du SDK SkyPay.
 */
final class SkyPay
{
    public function __construct(
        private readonly CheckoutManager $checkoutManager,
        private readonly PaymentManager $paymentManager,
        private readonly WebhookHandler $webhookHandler,
    ) {}

    /**
     * Accède au gestionnaire de checkout.
     */
    public function checkout(): CheckoutManager
    {
        return $this->checkoutManager;
    }

    /**
     * Accède au gestionnaire de paiement.
     */
    public function payment(): PaymentManager
    {
        return $this->paymentManager;
    }

    /**
     * Accède au gestionnaire de webhooks.
     */
    public function webhook(): WebhookHandler
    {
        return $this->webhookHandler;
    }
}