<?php

declare(strict_types=1);

namespace Skyden\SkyPay\ValueObjects;

use Skyden\SkyPay\Exceptions\ValidationException;

final class Money
{
    public function __construct(
        private readonly float $amount,
        private readonly string $currency,
    ) {
        if ($this->amount < 0) {
            throw new ValidationException('Le montant ne peut pas être négatif.');
        }

        if (strlen($this->currency) !== 3) {
            throw new ValidationException('La devise doit être un code ISO 4217 à 3 caractères.');
        }
    }

    public function getAmount(): float
    {
        return $this->amount;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    /**
     * Retourne le montant en centimes (pour les API qui attendent des entiers).
     */
    public function getAmountInCents(): int
    {
        return (int) round($this->amount * 100);
    }

    /**
     * Crée un objet Money à partir d'un montant en centimes.
     */
    public static function fromCents(int $cents, string $currency): self
    {
        return new self($cents / 100, $currency);
    }

    public function equals(self $other): bool
    {
        return $this->amount === $other->amount && $this->currency === $other->currency;
    }

    public function toArray(): array
    {
        return [
            'amount' => $this->amount,
            'currency' => $this->currency,
        ];
    }
}