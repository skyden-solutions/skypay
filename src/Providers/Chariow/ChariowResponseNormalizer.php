<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Providers\Chariow;

use Skyden\SkyPay\Enums\PaymentStatus;
use Skyden\SkyPay\Enums\PaymentProvider;
use Skyden\SkyPay\Enums\WebhookEventType;
use Skyden\SkyPay\ValueObjects\Money;
use Skyden\SkyPay\Exceptions\ProviderException;

final class ChariowResponseNormalizer
{
    /**
     * Normalise une réponse de création de checkout.
     */
    public function normalizeCheckoutResponse(array $response): array
    {
        // Structure attendue de Chariow:
        // {
        //   "id": "sal_xxx",
        //   "status": "awaiting_payment",
        //   "amount": 2500,
        //   "currency": "USD",
        //   "payment": { "checkout_url": "https://..." },
        //   "customer": { "email": "..." }
        // }

        if (!isset($response['id'])) {
            throw new ProviderException('Réponse Chariow invalide : id manquant.', 500);
        }

        $amount = $response['amount'] ?? 0;
        $currency = $response['currency'] ?? 'USD';

        return [
            'provider_payment_id' => $response['id'],
            'status' => $this->normalizeStatus($response['status'] ?? 'unknown'),
            'amount' => new Money($amount / 100, $currency), // Chariow retourne en centimes
            'currency' => $currency,
            'checkout_url' => $response['payment']['checkout_url'] ?? '',
            'customer_email' => $response['customer']['email'] ?? '',
            'raw' => $response,
        ];
    }

    /**
     * Normalise une réponse de récupération de paiement.
     */
    public function normalizePaymentResponse(array $response): array
    {
        // Structure attendue de Chariow pour GET /sales/{id}
        // {
        //   "id": "sal_xxx",
        //   "status": "completed",
        //   "amount": 2500,
        //   "currency": "USD",
        //   "payment": { "status": "success", "paid_at": "..." },
        //   "customer": { "email": "..." },
        //   "metadata": { ... }
        // }

        if (!isset($response['id'])) {
            throw new ProviderException('Réponse Chariow invalide : id manquant.', 500);
        }

        $amount = $response['amount'] ?? 0;
        $currency = $response['currency'] ?? 'USD';
        $paymentStatus = $response['payment']['status'] ?? $response['status'] ?? 'unknown';

        return [
            'provider_payment_id' => $response['id'],
            'status' => $this->normalizeStatus($paymentStatus),
            'amount' => new Money($amount / 100, $currency),
            'original_amount' => new Money($amount / 100, $currency),
            'customer_email' => $response['customer']['email'] ?? '',
            'metadata' => $response['metadata'] ?? [],
            'paid_at' => isset($response['payment']['paid_at']) 
                ? new \DateTimeImmutable($response['payment']['paid_at'])
                : null,
            'failure_reason' => $response['payment']['failure_reason'] ?? null,
            'discount_amount' => isset($response['discount_amount'])
                ? new Money($response['discount_amount'] / 100, $currency)
                : null,
            'raw' => $response,
        ];
    }

    /**
     * Normalise les statuts Chariow vers les statuts SkyPay.
     *
     * @throws ProviderException
     */
    public function normalizeStatus(string $status): PaymentStatus
    {
        return match ($status) {
            'awaiting_payment' => PaymentStatus::PENDING,
            'completed', 'success' => PaymentStatus::PAID,
            'failed' => PaymentStatus::FAILED,
            'abandoned' => PaymentStatus::CANCELLED,
            default => throw ProviderException::unknownStatus($status, 'Chariow'),
        };
    }

    /**
     * Normalise un événement webhook Chariow.
     */
    public function normalizeWebhookEvent(string $eventType, array $payload): array
    {
        // Mapping des événements Chariow vers SkyPay
        $eventMapping = [
            'successful.sale' => WebhookEventType::PAYMENT_SUCCEEDED,
            'failed.sale' => WebhookEventType::PAYMENT_FAILED,
            'abandoned.sale' => WebhookEventType::PAYMENT_CANCELLED,
            'created.sale' => WebhookEventType::PAYMENT_PENDING,
        ];

        if (!isset($eventMapping[$eventType])) {
            throw ProviderException::unknownStatus($eventType, 'Chariow webhook');
        }

        // Extraire l'ID de la vente du payload
        $saleId = $payload['data']['id'] ?? $payload['id'] ?? null;
        if ($saleId === null) {
            throw new ProviderException('ID de vente manquant dans le webhook Chariow.', 400);
        }

        return [
            'event_type' => $eventMapping[$eventType],
            'provider_payment_id' => $saleId,
            'payload' => $payload,
        ];
    }
}