<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Country;

use Skyden\SkyPay\Exceptions\ValidationException;

final class Country
{
    /**
     * Mapping ISO 3166-1 alpha-2 → Indicatif téléphonique.
     */
    private const COUNTRY_CODES = [
        'CD' => '243',
        'GB' => '44',
        'FR' => '33',
        'US' => '1',
        'CA' => '1',
        'NG' => '234',
        'KE' => '254',
        'ZA' => '27',
        'EG' => '20',
        'GH' => '233',
        'CI' => '225',
        'SN' => '221',
        'CM' => '237',
        'UG' => '256',
        'RW' => '250',
        // Ajouter d'autres pays selon les besoins
    ];

    public function __construct(
        private readonly string $code,
    ) {
        if (!preg_match('/^[A-Z]{2}$/', $code)) {
            throw new ValidationException('Le code pays doit être un ISO 3166-1 alpha-2 valide.');
        }
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getCallingCode(): ?string
    {
        return self::COUNTRY_CODES[$this->code] ?? null;
    }

    public function hasMobileMoneySupport(): bool
    {
        // Liste des pays africains avec support Mobile Money selon Chariow
        $mobileMoneyCountries = [
            'CD', 'NG', 'KE', 'ZA', 'EG', 'GH', 'CI', 'SN', 'CM', 'UG', 'RW',
        ];

        return in_array($this->code, $mobileMoneyCountries, true);
    }

    public function equals(Country $other): bool
    {
        return $this->code === $other->code;
    }

    public function __toString(): string
    {
        return $this->code;
    }
}