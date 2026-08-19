<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Repositories;

use Skyden\SkyPay\Checkout\PaymentSession;
use Skyden\SkyPay\Enums\PaymentStatus;

interface PaymentSessionRepositoryInterface
{
    public function save(PaymentSession $session): void;
    public function findByReference(string $reference): ?PaymentSession;
    public function findByProviderPaymentId(string $providerPaymentId): ?PaymentSession;
    public function findById(string $id): ?PaymentSession;
    public function updateStatus(string $reference, PaymentStatus $status): void;
    public function updateProviderPaymentId(string $reference, string $providerPaymentId): void;
    public function findByStatus(PaymentStatus $status): array;
    public function all(): array;
}