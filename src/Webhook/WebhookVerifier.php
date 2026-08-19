<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Webhook;

use Skyden\SkyPay\Exceptions\WebhookException;

final class WebhookVerifier
{
    private string $secret;

    public function __construct(string $secret)
    {
        $this->secret = $secret;
    }

    /**
     * Vérifie la signature HMAC-SHA256 d'un webhook Chariow.
     *
     * Important : Chariow signe le RAW body, pas le JSON parsé.
     *
     * @throws WebhookException
     */
    public function verify(string $rawBody, string $signature): void
    {
        if (empty($this->secret)) {
            throw WebhookException::invalidSignature('Secret webhook non configuré');
        }

        if (empty($signature)) {
            throw WebhookException::invalidSignature('Signature manquante');
        }

        // Calculer la signature attendue
        $expected = hash_hmac('sha256', $rawBody, $this->secret);

        // Comparaison sécurisée
        if (!hash_equals($expected, $signature)) {
            throw WebhookException::invalidSignature('La signature ne correspond pas');
        }
    }

    /**
     * Vérifie la présence du header d'idempotence.
     */
    public function verifyDeliveryId(?string $deliveryId): void
    {
        if (empty($deliveryId)) {
            throw WebhookException::invalidSignature('ID de livraison manquant');
        }
    }
}