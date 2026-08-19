<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Checkout;

use Skyden\SkyPay\Enums\PaymentStatus;
use Skyden\SkyPay\Enums\PaymentProvider;
use Skyden\SkyPay\ValueObjects\Money;

final class PaymentSession
{
    public function __construct(
        private readonly string $id,
        private readonly string $reference,
        private readonly string $productId,
        private readonly PaymentProvider $provider,
        private readonly string $providerPaymentId,
        private readonly string $customerEmail,
        private readonly string $country,
        private readonly Money $amount,
        private readonly PaymentStatus $status,
        private readonly array $metadata,
        private readonly string $checkoutUrl,
        private readonly \DateTimeImmutable $createdAt,
        private readonly ?\DateTimeImmutable $expiresAt = null,
    ) {}

    public function getId(): string
    {
        return $this->id;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getProductId(): string
    {
        return $this->productId;
    }

    public function getProvider(): PaymentProvider
    {
        return $this->provider;
    }

    public function getProviderPaymentId(): string
    {
        return $this->providerPaymentId;
    }

    public function getCustomerEmail(): string
    {
        return $this->customerEmail;
    }

    public function getCountry(): string
    {
        return $this->country;
    }

    public function getAmount(): Money
    {
        return $this->amount;
    }

    public function getStatus(): PaymentStatus
    {
        return $this->status;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function getCheckoutUrl(): string
    {
        return $this->checkoutUrl;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getExpiresAt(): ?\DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function isPending(): bool
    {
        return $this->status === PaymentStatus::PENDING;
    }

    public function isSuccessful(): bool
    {
        return $this->status === PaymentStatus::PAID;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'product_id' => $this->productId,
            'provider' => $this->provider->value,
            'provider_payment_id' => $this->providerPaymentId,
            'customer_email' => $this->customerEmail,
            'country' => $this->country,
            'amount' => $this->amount->toArray(),
            'status' => $this->status->value,
            'metadata' => $this->metadata,
            'checkout_url' => $this->checkoutUrl,
            'created_at' => $this->createdAt->format(\DateTimeInterface::ATOM),
            'expires_at' => $this->expiresAt?->format(\DateTimeInterface::ATOM),
        ];
    }
}