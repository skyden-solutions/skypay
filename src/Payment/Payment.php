<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Payment;

use Skyden\SkyPay\Enums\PaymentStatus;
use Skyden\SkyPay\Enums\PaymentProvider;
use Skyden\SkyPay\ValueObjects\Money;

final class Payment
{
    public function __construct(
        private readonly string $id,
        private readonly string $reference,
        private readonly PaymentProvider $provider,
        private readonly string $providerPaymentId,
        private readonly PaymentStatus $status,
        private readonly Money $amount,
        private readonly Money $originalAmount,
        private readonly ?Money $discountAmount,
        private readonly string $customerEmail,
        private readonly array $metadata,
        private readonly ?string $failureReason = null,
        private readonly ?\DateTimeImmutable $paidAt = null,
    ) {}

    public function getId(): string
    {
        return $this->id;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getProvider(): PaymentProvider
    {
        return $this->provider;
    }

    public function getProviderPaymentId(): string
    {
        return $this->providerPaymentId;
    }

    public function getStatus(): PaymentStatus
    {
        return $this->status;
    }

    public function getAmount(): Money
    {
        return $this->amount;
    }

    public function getOriginalAmount(): Money
    {
        return $this->originalAmount;
    }

    public function getDiscountAmount(): ?Money
    {
        return $this->discountAmount;
    }

    public function getCustomerEmail(): string
    {
        return $this->customerEmail;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function getFailureReason(): ?string
    {
        return $this->failureReason;
    }

    public function getPaidAt(): ?\DateTimeImmutable
    {
        return $this->paidAt;
    }

    public function isSuccessful(): bool
    {
        return $this->status === PaymentStatus::PAID;
    }

    public function isFailed(): bool
    {
        return $this->status === PaymentStatus::FAILED;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'provider' => $this->provider->value,
            'provider_payment_id' => $this->providerPaymentId,
            'status' => $this->status->value,
            'amount' => $this->amount->toArray(),
            'original_amount' => $this->originalAmount->toArray(),
            'discount_amount' => $this->discountAmount?->toArray(),
            'customer_email' => $this->customerEmail,
            'metadata' => $this->metadata,
            'failure_reason' => $this->failureReason,
            'paid_at' => $this->paidAt?->format(\DateTimeInterface::ATOM),
        ];
    }
}