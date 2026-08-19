<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Webhook;

use Skyden\SkyPay\Contracts\PaymentProviderInterface;
use Skyden\SkyPay\Enums\PaymentStatus;
use Skyden\SkyPay\Enums\WebhookEventType;
use Skyden\SkyPay\Exceptions\WebhookException;
use Skyden\SkyPay\Repositories\PaymentSessionRepositoryInterface;
use Skyden\SkyPay\Repositories\WebhookEventRepositoryInterface;
use Skyden\SkyPay\Payment\Payment;
use Skyden\SkyPay\ValueObjects\Money;
use Psr\Log\LoggerInterface;
use Skyden\SkyPay\Laravel\Events\PaymentPending;
use Skyden\SkyPay\Laravel\Events\PaymentSucceeded;
use Skyden\SkyPay\Laravel\Events\PaymentFailed;
use Skyden\SkyPay\Laravel\Events\PaymentCancelled;
use Skyden\SkyPay\Laravel\Events\PaymentExpired;

final class WebhookHandler
{
    private PaymentProviderInterface $provider;
    private WebhookVerifier $verifier;
    private PaymentSessionRepositoryInterface $sessionRepository;
    private WebhookEventRepositoryInterface $eventRepository;
    private $eventDispatcher;
    private ?LoggerInterface $logger;

    public function __construct(
        PaymentProviderInterface $provider,
        WebhookVerifier $verifier,
        PaymentSessionRepositoryInterface $sessionRepository,
        WebhookEventRepositoryInterface $eventRepository,
        $eventDispatcher,
        ?LoggerInterface $logger = null,
    ) {
        $this->provider = $provider;
        $this->verifier = $verifier;
        $this->sessionRepository = $sessionRepository;
        $this->eventRepository = $eventRepository;
        $this->eventDispatcher = $eventDispatcher;
        $this->logger = $logger;
    }

    /**
     * Traite un webhook entrant.
     *
     * @throws WebhookException
     */
    public function handle(string $rawBody, array $headers): WebhookEvent
    {
        // 1. Log du début du traitement
        $this->log('info', 'Début du traitement du webhook', [
            'headers' => $this->sanitizeHeaders($headers),
        ]);

        // 2. Vérifier la signature
        $signature = $headers['x-chariow-signature'] ?? null;
        $deliveryId = $headers['x-pulse-delivery-id'] ?? null;
        $eventType = $headers['x-pulse-event'] ?? null;

        if ($signature === null) {
            $this->log('warning', 'Signature webhook manquante');
            throw WebhookException::invalidSignature('Signature manquante');
        }

        if ($deliveryId === null) {
            $this->log('warning', 'ID de livraison webhook manquant');
            throw WebhookException::invalidSignature('ID de livraison manquant');
        }

        if ($eventType === null) {
            $this->log('warning', 'Type d\'événement webhook manquant');
            throw WebhookException::invalidSignature('Type d\'événement manquant');
        }

        $this->log('debug', 'Headers webhook validés', [
            'delivery_id' => $deliveryId,
            'event_type' => $eventType,
        ]);

        // 3. Vérifier la signature cryptographique
        try {
            $this->verifier->verify($rawBody, $signature);
            $this->verifier->verifyDeliveryId($deliveryId);
        } catch (WebhookException $e) {
            $this->log('warning', 'Échec de la vérification de la signature', [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }

        // 4. Vérifier l'idempotence
        if ($this->eventRepository->exists($deliveryId)) {
            $this->log('info', 'Événement webhook déjà traité (idempotence)', [
                'delivery_id' => $deliveryId,
            ]);
            throw WebhookException::eventAlreadyProcessed($deliveryId);
        }

        // 5. Parser le payload
        $payload = json_decode($rawBody, true);
        if ($payload === null || !is_array($payload)) {
            $this->log('error', 'Payload JSON invalide', [
                'raw_body' => substr($rawBody, 0, 500),
            ]);
            throw WebhookException::invalidSignature('Payload JSON invalide');
        }

        $this->log('debug', 'Payload webhook parsé', [
            'payload_keys' => array_keys($payload),
        ]);

        // 6. Traiter l'événement avec le provider
        try {
            $event = $this->provider->handleWebhook($payload, $headers);
        } catch (\Exception $e) {
            $this->log('error', 'Erreur lors du traitement du webhook par le provider', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }

        $this->log('info', 'Événement webhook normalisé', [
            'event_id' => $event->getId(),
            'event_type' => $event->getType()->value,
            'provider_payment_id' => $event->getProviderPaymentId(),
        ]);

        // 7. Mettre à jour la session de paiement
        try {
            $this->updatePaymentSession($event);
        } catch (\Exception $e) {
            $this->log('error', 'Erreur lors de la mise à jour de la session', [
                'error' => $e->getMessage(),
                'provider_payment_id' => $event->getProviderPaymentId(),
            ]);
            throw $e;
        }

        // 8. Persister l'événement webhook
        try {
            $this->eventRepository->save($event);
        } catch (\Exception $e) {
            $this->log('error', 'Erreur lors de la persistance de l\'événement', [
                'error' => $e->getMessage(),
                'event_id' => $event->getId(),
            ]);
            throw $e;
        }

        $this->log('info', 'Webhook traité avec succès', [
            'event_id' => $event->getId(),
            'event_type' => $event->getType()->value,
            'provider_payment_id' => $event->getProviderPaymentId(),
        ]);

        return $event;
    }

    /**
     * Met à jour la session de paiement en fonction de l'événement.
     */
    private function updatePaymentSession(WebhookEvent $event): void
    {
        // Récupérer la session existante
        $session = $this->sessionRepository->findByProviderPaymentId(
            $event->getProviderPaymentId()
        );

        if ($session === null) {
            $this->log('warning', 'Session de paiement non trouvée', [
                'provider_payment_id' => $event->getProviderPaymentId(),
            ]);
            return;
        }

        // Mettre à jour le statut
        $status = $event->getType()->toPaymentStatus();
        $oldStatus = $session->getStatus();

        $this->sessionRepository->updateStatus(
            $session->getReference(),
            $status
        );

        $this->log('debug', 'Statut de la session mis à jour', [
            'reference' => $session->getReference(),
            'old_status' => $oldStatus->value,
            'new_status' => $status->value,
        ]);

        // Déclencher l'event Laravel
        $this->dispatchEvent($status, $session);
    }

    /**
     * Dispatch l'event correspondant au statut.
     */
    private function dispatchEvent(PaymentStatus $status, $session): void
    {
        // Construire l'objet Payment
        $payment = new Payment(
            id: $session->getId(),
            reference: $session->getReference(),
            provider: $session->getProvider(),
            providerPaymentId: $session->getProviderPaymentId(),
            status: $status,
            amount: $session->getAmount(),
            originalAmount: $session->getAmount(),
            discountAmount: null,
            customerEmail: $session->getCustomerEmail(),
            metadata: $session->getMetadata(),
            failureReason: null,
            paidAt: $status === PaymentStatus::PAID ? new \DateTimeImmutable() : null,
        );

        // Déterminer la classe de l'event
        $eventClass = $this->getEventClass($status);

        if ($eventClass === null) {
            $this->log('warning', 'Aucun event pour le statut', [
                'status' => $status->value,
            ]);
            return;
        }

        // Créer l'event
        $event = new $eventClass($payment, $status);

        // Dispatcher l'event si le dispatcher a une méthode dispatch
        if (method_exists($this->eventDispatcher, 'dispatch')) {
            $this->eventDispatcher->dispatch($event);
            $this->log('debug', 'Event dispatché', [
                'event_class' => $eventClass,
                'reference' => $payment->getReference(),
                'status' => $status->value,
            ]);
        } else {
            $this->log('debug', 'Dispatcher ne supporte pas dispatch(), event créé mais non dispatché', [
                'event_class' => $eventClass,
                'reference' => $payment->getReference(),
            ]);
        }
    }

    /**
     * Retourne la classe d'event correspondant au statut.
     */
    private function getEventClass(PaymentStatus $status): ?string
    {
        $eventMap = [
            PaymentStatus::PENDING => PaymentPending::class,
            PaymentStatus::PAID => PaymentSucceeded::class,
            PaymentStatus::FAILED => PaymentFailed::class,
            PaymentStatus::CANCELLED => PaymentCancelled::class,
            PaymentStatus::EXPIRED => PaymentExpired::class,
        ];

        return $eventMap[$status] ?? null;
    }

    /**
     * Nettoie les headers pour le log.
     */
    private function sanitizeHeaders(array $headers): array
    {
        $sanitized = [];
        foreach ($headers as $key => $value) {
            // Ne pas logger les tokens complets
            if (str_contains($key, 'signature') || str_contains($key, 'token') || str_contains($key, 'secret')) {
                $sanitized[$key] = substr((string) $value, 0, 10) . '...';
            } else {
                $sanitized[$key] = $value;
            }
        }
        return $sanitized;
    }

    /**
     * Log un message.
     */
    private function log(string $level, string $message, array $context = []): void
    {
        if ($this->logger !== null) {
            $this->logger->log($level, '[SkyPay Webhook] ' . $message, $context);
        }
    }
}