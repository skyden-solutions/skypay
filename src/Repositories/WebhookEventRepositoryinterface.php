<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Repositories;

use Skyden\SkyPay\Webhook\WebhookEvent;

interface WebhookEventRepositoryInterface
{
    public function save(WebhookEvent $event): void;
    public function exists(string $eventId): bool;
    public function find(string $eventId): ?WebhookEvent;
    public function markAsProcessed(string $eventId): void;
    public function findByProviderPaymentId(string $providerPaymentId): array;
}