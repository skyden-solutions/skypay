<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Tests\Feature;

use PHPUnit\Framework\TestCase;
use Skyden\SkyPay\Checkout\CheckoutManager;
use Skyden\SkyPay\Checkout\CheckoutRequestValidator;
use Skyden\SkyPay\Country\CountryResolver;
use Skyden\SkyPay\Entities\Product;
use Skyden\SkyPay\Repositories\InMemory\InMemoryProductRepository;
use Skyden\SkyPay\Repositories\InMemory\InMemoryPaymentSessionRepository;
use Skyden\SkyPay\Providers\Chariow\ChariowProvider;
use Skyden\SkyPay\Providers\Chariow\ChariowClient;
use Skyden\SkyPay\Providers\Chariow\ChariowResponseNormalizer;
use Skyden\SkyPay\Exceptions\ValidationException;
use Skyden\SkyPay\Exceptions\CheckoutException;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;

class CheckoutManagerTest extends TestCase
{
    private CheckoutManager $checkoutManager;
    private InMemoryProductRepository $productRepository;
    private InMemoryPaymentSessionRepository $sessionRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->productRepository = new InMemoryProductRepository([
            new Product(
                id: 1,
                slug: 'seo-pro',
                name: 'SEO Pro',
                chariowProductId: 'seo-pro',
                active: true
            ),
        ]);

        $this->sessionRepository = new InMemoryPaymentSessionRepository();

        $mockHandler = new MockHandler([
            new Response(200, [], json_encode([
                'id' => 'sal_test_123',
                'status' => 'awaiting_payment',
                'amount' => 2500,
                'currency' => 'USD',
                'payment' => [
                    'checkout_url' => 'https://checkout.chariow.com/sal_test_123',
                ],
                'customer' => [
                    'email' => 'john@example.com',
                ],
            ])),
        ]);

        $handlerStack = HandlerStack::create($mockHandler);
        $httpClient = new GuzzleClient(['handler' => $handlerStack]);

        $chariowClient = new ChariowClient(
            apiKey: 'sk_test_xxx',
            httpClient: $httpClient
        );

        $chariowProvider = new ChariowProvider(
            client: $chariowClient,
            normalizer: new ChariowResponseNormalizer(),
            countryResolver: new CountryResolver('CD')
        );

        $this->checkoutManager = new CheckoutManager(
            provider: $chariowProvider,
            countryResolver: new CountryResolver('CD'),
            productRepository: $this->productRepository,
            sessionRepository: $this->sessionRepository,
            validator: new CheckoutRequestValidator()
        );
    }

    public function test_create_checkout_successfully(): void
    {
        $session = $this->checkoutManager->create([
            'product' => 'seo-pro',
            'customer' => [
                'name' => 'John Doe',
                'email' => 'john@example.com',
                'phone' => '+243812345678',
                'country' => 'CD',
            ],
            'metadata' => [
                'user_id' => 123,
            ],
        ]);

        $this->assertNotNull($session);
        $this->assertEquals('seo-pro', $session->getProductId());
        $this->assertEquals('john@example.com', $session->getCustomerEmail());
        // Le pays est résolu depuis le téléphone, donc '243' est le code pays
        // Mais on a explicitement fourni 'CD', donc il devrait être 'CD'
        $this->assertEquals('CD', $session->getCountry());
        $this->assertEquals('sal_test_123', $session->getProviderPaymentId());
        $this->assertStringContainsString('checkout.chariow.com', $session->getCheckoutUrl());
        $this->assertEquals(25.00, $session->getAmount()->getAmount());
        $this->assertEquals('USD', $session->getAmount()->getCurrency());

        $found = $this->sessionRepository->findByReference($session->getReference());
        $this->assertNotNull($found);
        $this->assertEquals($session->getReference(), $found->getReference());
    }

    public function test_create_checkout_throws_exception_when_product_not_found(): void
    {
        $this->expectException(CheckoutException::class);
        $this->expectExceptionMessage('Produit non trouvé : invalid-product');

        $this->checkoutManager->create([
            'product' => 'invalid-product',
            'customer' => [
                'name' => 'John Doe',
                'email' => 'john@example.com',
                'phone' => '+243812345678',
            ],
        ]);
    }

    public function test_create_checkout_throws_exception_when_validation_fails(): void
    {
        $this->expectException(ValidationException::class);

        $this->checkoutManager->create([
            'product' => 'seo-pro',
            'customer' => [
                'name' => 'John Doe',
                'email' => 'invalid-email',
                'phone' => '+243812345678',
            ],
        ]);
    }

    public function test_find_session_by_reference(): void
    {
        $session = $this->checkoutManager->create([
            'product' => 'seo-pro',
            'customer' => [
                'name' => 'John Doe',
                'email' => 'john@example.com',
                'phone' => '+243812345678',
            ],
        ]);

        $found = $this->checkoutManager->find($session->getReference());
        
        $this->assertNotNull($found);
        $this->assertEquals($session->getReference(), $found->getReference());
    }

    public function test_find_session_by_reference_returns_null_when_not_found(): void
    {
        $found = $this->checkoutManager->find('non-existent-reference');
        $this->assertNull($found);
    }
}