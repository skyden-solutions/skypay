<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Laravel\Repositories;

use Skyden\SkyPay\Webhook\WebhookEvent;
use Skyden\SkyPay\Enums\PaymentProvider;
use Skyden\SkyPay\Enums\WebhookEventType;
use Skyden\SkyPay\Repositories\WebhookEventRepositoryInterface;
use Skyden\SkyPay\Laravel\Models\WebhookEvent as WebhookEventModel;

final class EloquentWebhookEventRepository implements WebhookEventRepositoryInterface
{
    public function save(WebhookEvent $event): void
    {
        WebhookEventModel::updateOrCreate(
            ['event_id' => $event->getId()],
            [
                'provider' => $event->getProvider()->value,
                'event_type' => $event->getType()->value,
                'payload' => $event->getPayload(),
                'processed_at' => now(),
            ]
        );
    }

    public function exists(string $eventId): bool
    {
        return WebhookEventModel::where('event_id', $eventId)->exists();
    }

    public function find(string $eventId): ?WebhookEvent
    {
        $model = WebhookEventModel::where('event_id', $eventId)->first();

        if ($model === null) {
            return null;
        }

        return $this->toEntity($model);
    }

    public function markAsProcessed(string $eventId): void
    {
        WebhookEventModel::where('event_id', $eventId)
            ->update(['processed_at' => now()]);
    }

    public function findByProviderPaymentId(string $providerPaymentId): array
    {
        // Le provider_payment_id est dans le payload
        return WebhookEventModel::where('payload->data->id', $providerPaymentId)
            ->orWhere('payload->id', $providerPaymentId)
            ->get()
            ->map(fn($model) => $this->toEntity($model))
            ->toArray();
    }

    private function toEntity(WebhookEventModel $model): WebhookEvent
    {
        return new WebhookEvent(
            id: $model->event_id,
            provider: PaymentProvider::from($model->provider),
            type: WebhookEventType::from($model->event_type),
            providerPaymentId: $model->payload['data']['id'] ?? $model->payload['id'] ?? '',
            payload: $model->payload,
            occurredAt: $model->created_at->toDateTimeImmutable(),
        );
    }
}