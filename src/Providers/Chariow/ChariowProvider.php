<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Providers\Chariow;

use Ramsey\Uuid\Uuid;
use Skyden\SkyPay\Checkout\CheckoutRequest;
use Skyden\SkyPay\Checkout\PaymentSession;
use Skyden\SkyPay\Contracts\PaymentProviderInterface;
use Skyden\SkyPay\Enums\PaymentProvider;
use Skyden\SkyPay\Payment\Payment;
use Skyden\SkyPay\Webhook\WebhookEvent;
use Skyden\SkyPay\Exceptions\ProviderException;
use Skyden\SkyPay\Exceptions\WebhookException;
use Skyden\SkyPay\ValueObjects\Money;
use Skyden\SkyPay\Country\CountryResolver;

final class ChariowProvider implements PaymentProviderInterface
{
    private ChariowClient $client;
    private ChariowResponseNormalizer $normalizer;
    private CountryResolver $countryResolver;

    public function __construct(
        ChariowClient $client,
        ?ChariowResponseNormalizer $normalizer = null,
        ?CountryResolver $countryResolver = null
    ) {
        $this->client = $client;
        $this->normalizer = $normalizer ?? new ChariowResponseNormalizer();
        $this->countryResolver = $countryResolver ?? new CountryResolver();
    }

    public function createCheckout(CheckoutRequest $request): PaymentSession
    {
        $customer = $request->getCustomer();
        $parsedPhone = $this->countryResolver->parsePhone($customer->getPhone());

        // Résoudre le pays : priorité au pays explicite
        $countryCode = $customer->getCountry();
        if ($countryCode === null && isset($parsedPhone['country_code'])) {
            // Convertir le code téléphonique en code pays ISO
            $countryCode = $this->getCountryCodeFromCallingCode($parsedPhone['country_code']);
        }
        if ($countryCode === null) {
            $countryCode = 'CD'; // Fallback
        }

        $reference = Uuid::uuid4()->toString();

        $payload = [
            'product_id' => $request->getProduct(),
            'email' => $customer->getEmail(),
            'first_name' => $this->extractFirstName($customer->getName()),
            'last_name' => $this->extractLastName($customer->getName()),
            'phone' => [
                'number' => $parsedPhone['number'] ?? $customer->getPhone(),
                'country_code' => $parsedPhone['country_code'] ?? '243',
            ],
            'custom_metadata' => array_merge(
                $request->getMetadata(),
                ['skypay_reference' => $reference]
            ),
        ];

        if ($request->getRedirectUrl() !== null) {
            $payload['redirect_url'] = $request->getRedirectUrl();
        }

        if ($request->getDiscountCode() !== null) {
            $payload['discount_code'] = $request->getDiscountCode();
        }

        if ($request->getPaymentCurrency() !== null) {
            $payload['payment_currency'] = $request->getPaymentCurrency();
        }

        $response = $this->client->post('/checkout', $payload);
        $normalized = $this->normalizer->normalizeCheckoutResponse($response);

        return new PaymentSession(
            id: Uuid::uuid4()->toString(),
            reference: $reference,
            productId: $request->getProduct(),
            provider: PaymentProvider::CHARIOW,
            providerPaymentId: $normalized['provider_payment_id'],
            customerEmail: $normalized['customer_email'],
            country: $countryCode,
            amount: $normalized['amount'],
            status: $normalized['status'],
            metadata: $request->getMetadata(),
            checkoutUrl: $normalized['checkout_url'],
            createdAt: new \DateTimeImmutable(),
        );
    }

    public function getPayment(string $providerPaymentId): Payment
    {
        $response = $this->client->get('/sales/' . $providerPaymentId);
        $normalized = $this->normalizer->normalizePaymentResponse($response);

        return new Payment(
            id: $providerPaymentId,
            reference: $normalized['metadata']['skypay_reference'] ?? $providerPaymentId,
            provider: PaymentProvider::CHARIOW,
            providerPaymentId: $normalized['provider_payment_id'],
            status: $normalized['status'],
            amount: $normalized['amount'],
            originalAmount: $normalized['original_amount'],
            discountAmount: $normalized['discount_amount'] ?? null,
            customerEmail: $normalized['customer_email'],
            metadata: $normalized['metadata'],
            failureReason: $normalized['failure_reason'],
            paidAt: $normalized['paid_at'],
        );
    }

    public function handleWebhook(array $payload, array $headers): WebhookEvent
    {
        $eventType = $headers['x-pulse-event'] ?? null;
        $deliveryId = $headers['x-pulse-delivery-id'] ?? null;

        if ($eventType === null) {
            throw WebhookException::invalidSignature('Type d\'événement manquant');
        }

        if ($deliveryId === null) {
            throw WebhookException::invalidSignature('ID de livraison manquant');
        }

        try {
            $normalized = $this->normalizer->normalizeWebhookEvent($eventType, $payload);
        } catch (ProviderException $e) {
            // Convertir ProviderException en WebhookException pour les webhooks
            throw new WebhookException(
                'Type d\'événement webhook inconnu : ' . $eventType,
                400,
                $e,
                ['event_type' => $eventType]
            );
        }

        return new WebhookEvent(
            id: $deliveryId,
            provider: PaymentProvider::CHARIOW,
            type: $normalized['event_type'],
            providerPaymentId: $normalized['provider_payment_id'],
            payload: $payload,
            occurredAt: new \DateTimeImmutable(),
        );
    }

    public function getName(): string
    {
        return PaymentProvider::CHARIOW->value;
    }

    private function extractFirstName(string $name): string
    {
        $parts = explode(' ', trim($name));
        return $parts[0] ?? $name;
    }

    private function extractLastName(string $name): string
    {
        $parts = explode(' ', trim($name));
        return count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : '';
    }

    /**
     * Convertit un code téléphonique en code pays ISO 3166-1 alpha-2.
     */
    private function getCountryCodeFromCallingCode(string $callingCode): ?string
    {
        $map = [
            '243' => 'CD',
            '44' => 'GB',
            '33' => 'FR',
            '1' => 'US',
            '234' => 'NG',
            '254' => 'KE',
            '27' => 'ZA',
            '20' => 'EG',
            '233' => 'GH',
            '225' => 'CI',
            '221' => 'SN',
            '237' => 'CM',
            '256' => 'UG',
            '250' => 'RW',
        ];

        return $map[$callingCode] ?? null;
    }
}