<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Repositories\InMemory;

use Skyden\SkyPay\Webhook\WebhookEvent;
use Skyden\SkyPay\Repositories\WebhookEventRepositoryInterface;

final class InMemoryWebhookEventRepository implements WebhookEventRepositoryInterface
{
    private array $events = [];

    public function save(WebhookEvent $event): void
    {
        $this->events[$event->getId()] = $event;
    }

    public function exists(string $eventId): bool
    {
        return isset($this->events[$eventId]);
    }

    public function find(string $eventId): ?WebhookEvent
    {
        return $this->events[$eventId] ?? null;
    }

    public function markAsProcessed(string $eventId): void
    {
        // Dans un repository in-memory, on ne peut pas marquer comme traité
        // En réalité, on ferait un update
    }

    public function findByProviderPaymentId(string $providerPaymentId): array
    {
        $result = [];
        foreach ($this->events as $event) {
            if ($event->getProviderPaymentId() === $providerPaymentId) {
                $result[] = $event;
            }
        }
        return $result;
    }
}