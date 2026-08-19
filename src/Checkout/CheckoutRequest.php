<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Checkout;

use Skyden\SkyPay\ValueObjects\Customer;

final class CheckoutRequest
{
    public function __construct(
        private readonly string $product,
        private readonly Customer $customer,
        private readonly array $metadata = [],
        private readonly ?string $redirectUrl = null,
        private readonly ?string $discountCode = null,
        private readonly ?string $paymentCurrency = null,
    ) {
        if (empty($product)) {
            throw new \Skyden\SkyPay\Exceptions\ValidationException('Le produit est requis.');
        }
    }

    public function getProduct(): string
    {
        return $this->product;
    }

    public function getCustomer(): Customer
    {
        return $this->customer;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function getRedirectUrl(): ?string
    {
        return $this->redirectUrl;
    }

    public function getDiscountCode(): ?string
    {
        return $this->discountCode;
    }

    public function getPaymentCurrency(): ?string
    {
        return $this->paymentCurrency;
    }

    public function toArray(): array
    {
        return [
            'product' => $this->product,
            'customer' => $this->customer->toArray(),
            'metadata' => $this->metadata,
            'redirect_url' => $this->redirectUrl,
            'discount_code' => $this->discountCode,
            'payment_currency' => $this->paymentCurrency,
        ];
    }
}