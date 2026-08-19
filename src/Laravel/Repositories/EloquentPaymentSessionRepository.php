<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Laravel\Repositories;

use Skyden\SkyPay\Checkout\PaymentSession;
use Skyden\SkyPay\Enums\PaymentProvider;
use Skyden\SkyPay\Enums\PaymentStatus;
use Skyden\SkyPay\Repositories\PaymentSessionRepositoryInterface;
use Skyden\SkyPay\ValueObjects\Money;
use Skyden\SkyPay\Laravel\Models\PaymentSession as PaymentSessionModel;
use Skyden\SkyPay\Exceptions\PaymentException;

final class EloquentPaymentSessionRepository implements PaymentSessionRepositoryInterface
{
    public function save(PaymentSession $session): void
    {
        PaymentSessionModel::updateOrCreate(
            ['reference' => $session->getReference()],
            [
                'product_id' => $session->getProductId(),
                'provider' => $session->getProvider()->value,
                'provider_payment_id' => $session->getProviderPaymentId(),
                'customer_email' => $session->getCustomerEmail(),
                'country' => $session->getCountry(),
                'amount' => $session->getAmount()->getAmount(),
                'currency' => $session->getAmount()->getCurrency(),
                'status' => $session->getStatus()->value,
                'metadata' => $session->getMetadata(),
                'checkout_url' => $session->getCheckoutUrl(),
                'expires_at' => $session->getExpiresAt(),
            ]
        );
    }

    public function findByReference(string $reference): ?PaymentSession
    {
        $model = PaymentSessionModel::where('reference', $reference)->first();

        if ($model === null) {
            return null;
        }

        return $this->toEntity($model);
    }

    public function findByProviderPaymentId(string $providerPaymentId): ?PaymentSession
    {
        $model = PaymentSessionModel::where('provider_payment_id', $providerPaymentId)->first();

        if ($model === null) {
            return null;
        }

        return $this->toEntity($model);
    }

    public function findById(string $id): ?PaymentSession
    {
        $model = PaymentSessionModel::find($id);

        if ($model === null) {
            return null;
        }

        return $this->toEntity($model);
    }

    public function updateStatus(string $reference, PaymentStatus $status): void
    {
        $model = PaymentSessionModel::where('reference', $reference)->first();

        if ($model === null) {
            throw PaymentException::sessionNotFound($reference);
        }

        $model->status = $status->value;
        $model->save();
    }

    public function updateProviderPaymentId(string $reference, string $providerPaymentId): void
    {
        $model = PaymentSessionModel::where('reference', $reference)->first();

        if ($model === null) {
            throw PaymentException::sessionNotFound($reference);
        }

        $model->provider_payment_id = $providerPaymentId;
        $model->save();
    }

    public function findByStatus(PaymentStatus $status): array
    {
        return PaymentSessionModel::where('status', $status->value)
            ->get()
            ->map(fn($model) => $this->toEntity($model))
            ->toArray();
    }

    public function all(): array
    {
        return PaymentSessionModel::all()
            ->map(fn($model) => $this->toEntity($model))
            ->toArray();
    }

    private function toEntity(PaymentSessionModel $model): PaymentSession
    {
        return new PaymentSession(
            id: (string) $model->id,
            reference: $model->reference,
            productId: (string) $model->product_id,
            provider: PaymentProvider::from($model->provider),
            providerPaymentId: $model->provider_payment_id ?? '',
            customerEmail: $model->customer_email,
            country: $model->country,
            amount: new Money(
                amount: (float) $model->amount,
                currency: $model->currency
            ),
            status: PaymentStatus::from($model->status),
            metadata: $model->metadata ?? [],
            checkoutUrl: $model->checkout_url ?? '',
            createdAt: $model->created_at->toDateTimeImmutable(),
            expiresAt: $model->expires_at?->toDateTimeImmutable(),
        );
    }
}