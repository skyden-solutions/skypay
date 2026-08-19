<?php

declare(strict_types=1);

namespace Skyden\SkyPay\ValueObjects;

use Skyden\SkyPay\Exceptions\ValidationException;

final class Customer
{
    public function __construct(
        private readonly string $name,
        private readonly string $email,
        private readonly string $phone,
        private readonly ?string $country = null,
    ) {
        if (empty($name)) {
            throw new ValidationException('Le nom du client est requis.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new ValidationException('L\'email du client est invalide.');
        }

        if (empty($phone)) {
            throw new ValidationException('Le téléphone du client est requis.');
        }

        // Le pays n'est pas obligatoire, mais s'il est fourni, il doit être valide
        if ($country !== null && !preg_match('/^[A-Z]{2}$/', $country)) {
            throw new ValidationException('Le pays doit être un code ISO 3166-1 alpha-2.');
        }
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getPhone(): string
    {
        return $this->phone;
    }

    public function getCountry(): ?string
    {
        return $this->country;
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'country' => $this->country,
        ];
    }
}