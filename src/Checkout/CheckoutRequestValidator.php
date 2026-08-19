<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Checkout;

use Skyden\SkyPay\Exceptions\ValidationException;

final class CheckoutRequestValidator
{
    private array $rules = [];

    public function __construct()
    {
        $this->rules = [
            'product' => ['required', 'string', 'max:255'],
            'customer' => ['required', 'array'],
            'customer.name' => ['required', 'string', 'max:255'],
            'customer.email' => ['required', 'email', 'max:255'],
            'customer.phone' => ['required', 'string', 'max:50'],
            'customer.country' => ['nullable', 'string', 'size:2', 'regex:/^[A-Z]{2}$/'],
            'metadata' => ['nullable', 'array'],
            'redirect_url' => ['nullable', 'url'],
            'discount_code' => ['nullable', 'string', 'max:50'],
            'payment_currency' => ['nullable', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
        ];
    }

    /**
     * Valide la requête de checkout.
     *
     * @throws ValidationException
     */
    public function validate(array $data): array
    {
        $errors = [];

        // Validation simple (on pourrait utiliser un validateur plus avancé)
        foreach ($this->rules as $field => $rules) {
            $value = $this->getNestedValue($data, $field);
            
            foreach ($rules as $rule) {
                $error = $this->applyRule($field, $value, $rule);
                if ($error !== null) {
                    $errors[$field][] = $error;
                }
            }
        }

        if (!empty($errors)) {
            throw new ValidationException('Validation de la requête échouée.', $errors);
        }

        return $data;
    }

    private function getNestedValue(array $data, string $path)
    {
        $segments = explode('.', $path);
        $current = $data;

        foreach ($segments as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return null;
            }
            $current = $current[$segment];
        }

        return $current;
    }

    private function applyRule(string $field, $value, string $rule): ?string
    {
        if ($rule === 'required' && (is_null($value) || $value === '' || $value === [])) {
            return 'Le champ est requis.';
        }

        if ($rule === 'string' && !is_string($value) && $value !== null) {
            return 'Le champ doit être une chaîne de caractères.';
        }

        if (str_starts_with($rule, 'max:') && is_string($value)) {
            $max = (int) substr($rule, 4);
            if (strlen($value) > $max) {
                return sprintf('Le champ ne doit pas dépasser %d caractères.', $max);
            }
        }

        if ($rule === 'email' && $value !== null && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return 'L\'email n\'est pas valide.';
        }

        if ($rule === 'url' && $value !== null && !filter_var($value, FILTER_VALIDATE_URL)) {
            return 'L\'URL n\'est pas valide.';
        }

        if (str_starts_with($rule, 'size:') && is_string($value)) {
            $size = (int) substr($rule, 5);
            if (strlen($value) !== $size) {
                return sprintf('Le champ doit faire exactement %d caractères.', $size);
            }
        }

        if (str_starts_with($rule, 'regex:') && is_string($value)) {
            $pattern = substr($rule, 6);
            if (!preg_match($pattern, $value)) {
                return 'Le champ ne respecte pas le format attendu.';
            }
        }

        if ($rule === 'array' && !is_array($value) && $value !== null) {
            return 'Le champ doit être un tableau.';
        }

        return null;
    }
}