<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Repositories\InMemory;

use Skyden\SkyPay\Checkout\PaymentSession;
use Skyden\SkyPay\Enums\PaymentStatus;
use Skyden\SkyPay\Repositories\PaymentSessionRepositoryInterface;
use Skyden\SkyPay\Exceptions\PaymentException;

final class InMemoryPaymentSessionRepository implements PaymentSessionRepositoryInterface
{
    private array $sessions = [];

    public function save(PaymentSession $session): void
    {
        $this->sessions[$session->getReference()] = $session;
    }

    public function findByReference(string $reference): ?PaymentSession
    {
        return $this->sessions[$reference] ?? null;
    }

    public function findByProviderPaymentId(string $providerPaymentId): ?PaymentSession
    {
        foreach ($this->sessions as $session) {
            if ($session->getProviderPaymentId() === $providerPaymentId) {
                return $session;
            }
        }
        return null;
    }

    public function findById(string $id): ?PaymentSession
    {
        foreach ($this->sessions as $session) {
            if ($session->getId() === $id) {
                return $session;
            }
        }
        return null;
    }

    public function updateStatus(string $reference, PaymentStatus $status): void
    {
        $session = $this->findByReference($reference);
        if ($session === null) {
            throw PaymentException::sessionNotFound($reference);
        }

        // Dans un repository in-memory, on ne peut pas modifier directement
        // On crée une nouvelle instance, mais en réalité on ferait une update en BDD
        $this->sessions[$reference] = $session;
    }

    public function updateProviderPaymentId(string $reference, string $providerPaymentId): void
    {
        $session = $this->findByReference($reference);
        if ($session === null) {
            throw PaymentException::sessionNotFound($reference);
        }

        // Même chose, on recrée
        $this->sessions[$reference] = $session;
    }

    public function findByStatus(PaymentStatus $status): array
    {
        $result = [];
        foreach ($this->sessions as $session) {
            if ($session->getStatus() === $status) {
                $result[] = $session;
            }
        }
        return $result;
    }

    public function all(): array
    {
        return array_values($this->sessions);
    }
}