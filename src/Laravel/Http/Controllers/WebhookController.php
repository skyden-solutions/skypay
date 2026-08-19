<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Laravel\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Skyden\SkyPay\Webhook\WebhookHandler;
use Skyden\SkyPay\Exceptions\WebhookException;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    private WebhookHandler $handler;

    public function __construct(WebhookHandler $handler)
    {
        $this->handler = $handler;
    }

    /**
     * Point d'entrée des webhooks Chariow.
     */
    public function __invoke(Request $request): Response
    {
        try {
            // Récupérer le raw body (important pour la signature)
            $rawBody = $request->getContent();
            
            // Récupérer les headers
            $headers = [
                'x-chariow-signature' => $request->header('x-chariow-signature'),
                'x-pulse-delivery-id' => $request->header('x-pulse-delivery-id'),
                'x-pulse-event' => $request->header('x-pulse-event'),
            ];

            // Traiter le webhook
            $event = $this->handler->handle($rawBody, $headers);

            // Log de succès
            Log::info('Webhook Chariow traité avec succès', [
                'event_id' => $event->getId(),
                'event_type' => $event->getType()->value,
                'provider_payment_id' => $event->getProviderPaymentId(),
            ]);

            return response('Webhook processed', 200);
        } catch (WebhookException $e) {
            // Log de l'erreur
            Log::warning('Erreur webhook Chariow', [
                'message' => $e->getMessage(),
                'code' => $e->getCode(),
                'context' => $e->getContext(),
            ]);

            if ($e->getCode() === 401) {
                return response('Unauthorized', 401);
            }

            if ($e->getCode() === 409) {
                return response('Already processed', 200);
            }

            return response('Webhook error: ' . $e->getMessage(), 400);
        } catch (\Exception $e) {
            Log::error('Erreur inattendue lors du traitement du webhook', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response('Internal server error', 500);
        }
    }
}