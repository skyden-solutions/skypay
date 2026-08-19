<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Webhook;

use Skyden\SkyPay\Enums\WebhookEventType;
use Skyden\SkyPay\Enums\PaymentProvider;

final class WebhookEvent
{
    public function __construct(
        private readonly string $id,
        private readonly PaymentProvider $provider,
        private readonly WebhookEventType $type,
        private readonly string $providerPaymentId,
        private readonly array $payload,
        private readonly \DateTimeImmutable $occurredAt,
    ) {}

    public function getId(): string
    {
        return $this->id;
    }

    public function getProvider(): PaymentProvider
    {
        return $this->provider;
    }

    public function getType(): WebhookEventType
    {
        return $this->type;
    }

    public function getProviderPaymentId(): string
    {
        return $this->providerPaymentId;
    }

    public function getPayload(): array
    {
        return $this->payload;
    }

    public function getOccurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'provider' => $this->provider->value,
            'type' => $this->type->value,
            'provider_payment_id' => $this->providerPaymentId,
            'payload' => $this->payload,
            'occurred_at' => $this->occurredAt->format(\DateTimeInterface::ATOM),
        ];
    }
}