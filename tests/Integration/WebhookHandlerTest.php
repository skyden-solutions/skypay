<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Skyden\SkyPay\Webhook\WebhookHandler;
use Skyden\SkyPay\Webhook\WebhookVerifier;
use Skyden\SkyPay\Providers\Chariow\ChariowProvider;
use Skyden\SkyPay\Providers\Chariow\ChariowClient;
use Skyden\SkyPay\Providers\Chariow\ChariowResponseNormalizer;
use Skyden\SkyPay\Repositories\InMemory\InMemoryPaymentSessionRepository;
use Skyden\SkyPay\Repositories\InMemory\InMemoryWebhookEventRepository;
use Skyden\SkyPay\Exceptions\WebhookException;
use Skyden\SkyPay\Country\CountryResolver;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;

// Interface mock pour les tests sans Laravel
interface TestDispatcherInterface
{
    public function dispatch($event);
}

class TestDispatcher implements TestDispatcherInterface
{
    public function dispatch($event)
    {
        // Ne fait rien pour les tests, retourne simplement l'événement
        return $event;
    }
}

class WebhookHandlerTest extends TestCase
{
    private WebhookHandler $handler;
    private InMemoryPaymentSessionRepository $sessionRepository;
    private InMemoryWebhookEventRepository $eventRepository;
    private string $webhookSecret = 'whsec_test_123';

    protected function setUp(): void
    {
        parent::setUp();

        $this->sessionRepository = new InMemoryPaymentSessionRepository();
        $this->eventRepository = new InMemoryWebhookEventRepository();

        // Mock du client HTTP pour les appels à l'API Chariow
        $mockHandler = new MockHandler([
            new Response(200, [], json_encode([
                'id' => 'sal_test_123',
                'status' => 'completed',
                'amount' => 2500,
                'currency' => 'USD',
                'customer' => ['email' => 'john@example.com'],
                'payment' => ['status' => 'success'],
            ])),
            new Response(200, [], json_encode([
                'id' => 'sal_test_456',
                'status' => 'failed',
                'amount' => 2500,
                'currency' => 'USD',
                'customer' => ['email' => 'john@example.com'],
                'payment' => [
                    'status' => 'failed',
                    'failure_reason' => 'card_declined',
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
            countryResolver: new CountryResolver()
        );

        $verifier = new WebhookVerifier($this->webhookSecret);
        $dispatcher = new TestDispatcher();

        $this->handler = new WebhookHandler(
            provider: $chariowProvider,
            verifier: $verifier,
            sessionRepository: $this->sessionRepository,
            eventRepository: $this->eventRepository,
            eventDispatcher: $dispatcher
        );
    }

    public function test_handle_valid_webhook_successful_sale(): void
    {
        $payload = [
            'data' => [
                'id' => 'sal_test_123',
                'status' => 'completed',
                'amount' => 2500,
                'currency' => 'USD',
                'customer' => [
                    'email' => 'john@example.com',
                ],
                'payment' => [
                    'status' => 'success',
                ],
            ],
        ];

        $rawBody = json_encode($payload);
        $signature = hash_hmac('sha256', $rawBody, $this->webhookSecret);

        $headers = [
            'x-chariow-signature' => $signature,
            'x-pulse-delivery-id' => 'del_123',
            'x-pulse-event' => 'successful.sale',
        ];

        $event = $this->handler->handle($rawBody, $headers);

        $this->assertNotNull($event);
        $this->assertEquals('del_123', $event->getId());
        $this->assertEquals('payment.succeeded', $event->getType()->value);
        $this->assertEquals('sal_test_123', $event->getProviderPaymentId());

        // Vérifier que l'événement a été persisté
        $this->assertTrue($this->eventRepository->exists('del_123'));
    }

    public function test_handle_valid_webhook_failed_sale(): void
    {
        $payload = [
            'data' => [
                'id' => 'sal_test_456',
                'status' => 'failed',
                'amount' => 2500,
                'currency' => 'USD',
                'customer' => [
                    'email' => 'john@example.com',
                ],
                'payment' => [
                    'status' => 'failed',
                    'failure_reason' => 'card_declined',
                ],
            ],
        ];

        $rawBody = json_encode($payload);
        $signature = hash_hmac('sha256', $rawBody, $this->webhookSecret);

        $headers = [
            'x-chariow-signature' => $signature,
            'x-pulse-delivery-id' => 'del_456',
            'x-pulse-event' => 'failed.sale',
        ];

        $event = $this->handler->handle($rawBody, $headers);

        $this->assertNotNull($event);
        $this->assertEquals('del_456', $event->getId());
        $this->assertEquals('payment.failed', $event->getType()->value);
        $this->assertEquals('sal_test_456', $event->getProviderPaymentId());

        // Vérifier que l'événement a été persisté
        $this->assertTrue($this->eventRepository->exists('del_456'));
    }

    public function test_handle_webhook_rejects_invalid_signature(): void
    {
        $this->expectException(WebhookException::class);
        $this->expectExceptionMessage('La signature ne correspond pas');

        $payload = ['data' => ['id' => 'sal_test_123']];
        $rawBody = json_encode($payload);
        $invalidSignature = 'invalid_signature';

        $headers = [
            'x-chariow-signature' => $invalidSignature,
            'x-pulse-delivery-id' => 'del_123',
            'x-pulse-event' => 'successful.sale',
        ];

        $this->handler->handle($rawBody, $headers);
    }

    public function test_handle_webhook_rejects_missing_signature(): void
    {
        $this->expectException(WebhookException::class);
        $this->expectExceptionMessage('Signature manquante');

        $payload = ['data' => ['id' => 'sal_test_123']];
        $rawBody = json_encode($payload);

        $headers = [
            'x-pulse-delivery-id' => 'del_123',
            'x-pulse-event' => 'successful.sale',
        ];

        $this->handler->handle($rawBody, $headers);
    }

    public function test_handle_webhook_rejects_missing_delivery_id(): void
    {
        $this->expectException(WebhookException::class);
        $this->expectExceptionMessage('ID de livraison manquant');

        $payload = ['data' => ['id' => 'sal_test_123']];
        $rawBody = json_encode($payload);
        $signature = hash_hmac('sha256', $rawBody, $this->webhookSecret);

        $headers = [
            'x-chariow-signature' => $signature,
            'x-pulse-event' => 'successful.sale',
        ];

        $this->handler->handle($rawBody, $headers);
    }

    public function test_handle_webhook_rejects_missing_event_type(): void
    {
        $this->expectException(WebhookException::class);
        $this->expectExceptionMessage('Type d\'événement manquant');

        $payload = ['data' => ['id' => 'sal_test_123']];
        $rawBody = json_encode($payload);
        $signature = hash_hmac('sha256', $rawBody, $this->webhookSecret);

        $headers = [
            'x-chariow-signature' => $signature,
            'x-pulse-delivery-id' => 'del_123',
        ];

        $this->handler->handle($rawBody, $headers);
    }

    public function test_handle_webhook_rejects_duplicate_event(): void
    {
        // Premier traitement
        $payload = ['data' => ['id' => 'sal_test_123']];
        $rawBody = json_encode($payload);
        $signature = hash_hmac('sha256', $rawBody, $this->webhookSecret);

        $headers = [
            'x-chariow-signature' => $signature,
            'x-pulse-delivery-id' => 'del_123',
            'x-pulse-event' => 'successful.sale',
        ];

        $this->handler->handle($rawBody, $headers);

        // Deuxième traitement avec le même delivery_id
        $this->expectException(WebhookException::class);
        $this->expectExceptionMessage('Événement webhook déjà traité');

        $this->handler->handle($rawBody, $headers);
    }

    public function test_handle_webhook_rejects_unknown_event_type(): void
    {
        $this->expectException(WebhookException::class);
        $this->expectExceptionMessage('Type d\'événement webhook inconnu : unknown.event');

        $payload = ['data' => ['id' => 'sal_test_123']];
        $rawBody = json_encode($payload);
        $signature = hash_hmac('sha256', $rawBody, $this->webhookSecret);

        $headers = [
            'x-chariow-signature' => $signature,
            'x-pulse-delivery-id' => 'del_123',
            'x-pulse-event' => 'unknown.event',
        ];

        $this->handler->handle($rawBody, $headers);
    }

    public function test_handle_webhook_rejects_invalid_json_payload(): void
    {
        $this->expectException(WebhookException::class);
        $this->expectExceptionMessage('Payload JSON invalide');

        $rawBody = 'this is not a valid json';
        $signature = hash_hmac('sha256', $rawBody, $this->webhookSecret);

        $headers = [
            'x-chariow-signature' => $signature,
            'x-pulse-delivery-id' => 'del_123',
            'x-pulse-event' => 'successful.sale',
        ];

        $this->handler->handle($rawBody, $headers);
    }

    public function test_handle_webhook_with_session_not_found(): void
    {
        // Le webhook est traité même si la session n'existe pas encore
        $payload = [
            'data' => [
                'id' => 'sal_unknown_999',
                'status' => 'completed',
                'amount' => 2500,
                'currency' => 'USD',
                'customer' => [
                    'email' => 'john@example.com',
                ],
                'payment' => [
                    'status' => 'success',
                ],
            ],
        ];

        $rawBody = json_encode($payload);
        $signature = hash_hmac('sha256', $rawBody, $this->webhookSecret);

        $headers = [
            'x-chariow-signature' => $signature,
            'x-pulse-delivery-id' => 'del_999',
            'x-pulse-event' => 'successful.sale',
        ];

        // Le webhook devrait être traité sans erreur même si la session n'existe pas
        $event = $this->handler->handle($rawBody, $headers);

        $this->assertNotNull($event);
        $this->assertEquals('del_999', $event->getId());
        $this->assertEquals('payment.succeeded', $event->getType()->value);
        $this->assertEquals('sal_unknown_999', $event->getProviderPaymentId());

        // L'événement est persisté même si la session n'existe pas
        $this->assertTrue($this->eventRepository->exists('del_999'));
    }
}