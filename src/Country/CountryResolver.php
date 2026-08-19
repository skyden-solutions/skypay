<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Country;

use Skyden\SkyPay\ValueObjects\Customer;
use libphonenumber\PhoneNumberUtil;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\NumberParseException;
use Skyden\SkyPay\Exceptions\ValidationException;

final class CountryResolver
{
    private PhoneNumberUtil $phoneUtil;
    private string $fallbackCountry;
    private ?string $ipServiceUrl;

    public function __construct(
        string $fallbackCountry = 'CD',
        ?string $ipServiceUrl = null
    ) {
        $this->phoneUtil = PhoneNumberUtil::getInstance();
        $this->fallbackCountry = $fallbackCountry;
        $this->ipServiceUrl = $ipServiceUrl;
    }

    /**
     * Résout le pays en priorité :
     * 1. Pays explicitement fourni dans Customer
     * 2. Pays du téléphone (via libphonenumber)
     * 3. Pays via IP (service externe)
     * 4. Pays de fallback configuré
     */
    public function resolve(Customer $customer, ?string $ip = null): Country
    {
        // 1. Pays explicite
        if ($customer->getCountry() !== null) {
            return new Country($customer->getCountry());
        }

        // 2. Pays du téléphone
        $phoneCountry = $this->resolveFromPhone($customer->getPhone());
        if ($phoneCountry !== null) {
            return $phoneCountry;
        }

        // 3. Pays via IP
        if ($ip !== null && $this->ipServiceUrl !== null) {
            $ipCountry = $this->resolveFromIp($ip);
            if ($ipCountry !== null) {
                return $ipCountry;
            }
        }

        // 4. Fallback
        return new Country($this->fallbackCountry);
    }

    private function resolveFromPhone(string $phone): ?Country
    {
        try {
            $parsed = $this->phoneUtil->parse($phone, null);
            
            // Vérifier que le numéro est valide
            if (!$this->phoneUtil->isValidNumber($parsed)) {
                return null;
            }

            // Récupérer le code pays
            $regionCode = $this->phoneUtil->getRegionCodeForNumber($parsed);
            
            if ($regionCode !== null) {
                return new Country($regionCode);
            }

            return null;
        } catch (NumberParseException $e) {
            return null;
        }
    }

    private function resolveFromIp(string $ip): ?Country
    {
        // TODO: Implémenter via un service IP (ipapi.co, ipinfo.io, etc.)
        // Pour l'instant, on retourne null
        return null;
    }

    /**
     * Extrait le numéro et le code pays d'un téléphone.
     * Utile pour Chariow qui attend phone.number + phone.country_code.
     */
    public function parsePhone(string $phone): array
    {
        try {
            $parsed = $this->phoneUtil->parse($phone, null);
            
            if (!$this->phoneUtil->isValidNumber($parsed)) {
                return [
                    'number' => $phone,
                    'country_code' => null,
                ];
            }

            $number = $this->phoneUtil->format($parsed, PhoneNumberFormat::E164);
            // Format E164: +243812345678
            // On enlève le + et le code pays pour obtenir le numéro national
            $countryCode = $parsed->getCountryCode();
            $nationalNumber = (string) $parsed->getNationalNumber();

            return [
                'number' => $nationalNumber,
                'country_code' => (string) $countryCode,
            ];
        } catch (NumberParseException $e) {
            // Si le parsing échoue, on renvoie tel quel
            return [
                'number' => $phone,
                'country_code' => null,
            ];
        }
    }
}