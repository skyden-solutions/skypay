<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Checkout;

use Skyden\SkyPay\Contracts\PaymentProviderInterface;
use Skyden\SkyPay\Country\CountryResolver;
use Skyden\SkyPay\Enums\PaymentProvider;
use Skyden\SkyPay\Enums\PaymentStatus;
use Skyden\SkyPay\Exceptions\CheckoutException;
use Skyden\SkyPay\Exceptions\ValidationException;
use Skyden\SkyPay\Repositories\PaymentSessionRepositoryInterface;
use Skyden\SkyPay\Repositories\ProductRepositoryInterface;
use Skyden\SkyPay\ValueObjects\Customer;
use Skyden\SkyPay\ValueObjects\Money;

final class CheckoutManager
{
    public function __construct(
        private readonly PaymentProviderInterface $provider,
        private readonly CountryResolver $countryResolver,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly PaymentSessionRepositoryInterface $sessionRepository,
        private readonly CheckoutRequestValidator $validator,
    ) {}

    /**
     * Crée une session de paiement.
     *
     * @throws ValidationException
     * @throws CheckoutException
     */
    public function create(array $data): PaymentSession
    {
        // 1. Valider la requête
        $validated = $this->validator->validate($data);

        // 2. Construire l'objet Customer
        $customer = new Customer(
            name: $validated['customer']['name'],
            email: $validated['customer']['email'],
            phone: $validated['customer']['phone'],
            country: $validated['customer']['country'] ?? null,
        );

        // 3. Résoudre le produit
        $product = $this->productRepository->findBySlug($validated['product']);
        if ($product === null) {
            throw CheckoutException::productNotFound($validated['product']);
        }

        // 4. Résoudre le pays
        $country = $this->countryResolver->resolve(
            $customer,
            $_SERVER['REMOTE_ADDR'] ?? null
        );

        // 5. Résoudre le téléphone (parsing pour Chariow)
        $parsedPhone = $this->countryResolver->parsePhone($customer->getPhone());

        // 6. Construire la requête pour le provider
        $checkoutRequest = new CheckoutRequest(
            product: $product->getChariowProductId(),
            customer: $customer,
            metadata: array_merge(
                $validated['metadata'] ?? [],
                ['skypay_product_slug' => $product->getSlug()]
            ),
            redirectUrl: $validated['redirect_url'] ?? null,
            discountCode: $validated['discount_code'] ?? null,
            paymentCurrency: $validated['payment_currency'] ?? null,
        );

        // 7. Appeler le provider
        try {
            $session = $this->provider->createCheckout($checkoutRequest);
        } catch (\Exception $e) {
            throw CheckoutException::providerError(
                $e->getMessage(),
                ['product' => $product->getSlug()]
            );
        }

        // 8. Persister la session en base de données
        $this->sessionRepository->save($session);

        return $session;
    }

    /**
     * Récupère une session par sa référence.
     */
    public function find(string $reference): ?PaymentSession
    {
        return $this->sessionRepository->findByReference($reference);
    }

    /**
     * Récupère une session par son ID provider.
     */
    public function findByProviderPaymentId(string $providerPaymentId): ?PaymentSession
    {
        return $this->sessionRepository->findByProviderPaymentId($providerPaymentId);
    }

    /**
     * Met à jour le statut d'une session.
     */
    public function updateStatus(string $reference, PaymentStatus $status): void
    {
        $session = $this->find($reference);
        if ($session === null) {
            throw CheckoutException::invalidRequest(
                sprintf('Session non trouvée : %s', $reference)
            );
        }

        $this->sessionRepository->updateStatus($reference, $status);
    }
}