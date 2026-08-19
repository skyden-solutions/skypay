<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Exceptions;

class WebhookException extends SkyPayException
{
    public static function invalidSignature(string $reason = 'Signature invalide'): self
    {
        return new self(
            sprintf('Signature webhook invalide : %s', $reason),
            401,
            null,
            ['reason' => $reason]
        );
    }

    public static function eventAlreadyProcessed(string $eventId): self
    {
        return new self(
            sprintf('Événement webhook déjà traité : %s', $eventId),
            409,
            null,
            ['event_id' => $eventId]
        );
    }

    public static function unknownEventType(string $eventType): self
    {
        return new self(
            sprintf('Type d\'événement webhook inconnu : %s', $eventType),
            400,
            null,
            ['event_type' => $eventType]
        );
    }
}