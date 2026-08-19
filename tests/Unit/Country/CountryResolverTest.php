<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Tests\Unit\Country;

use PHPUnit\Framework\TestCase;
use Skyden\SkyPay\Country\CountryResolver;
use Skyden\SkyPay\Country\Country;
use Skyden\SkyPay\ValueObjects\Customer;

class CountryResolverTest extends TestCase
{
    private CountryResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resolver = new CountryResolver(
            fallbackCountry: 'CD',
            ipServiceUrl: null
        );
    }

    public function test_resolve_explicit_country(): void
    {
        $customer = new Customer(
            name: 'John Doe',
            email: 'john@example.com',
            phone: '+243812345678',
            country: 'FR'
        );

        $country = $this->resolver->resolve($customer);
        
        $this->assertEquals('FR', $country->getCode());
    }

    public function test_resolve_from_phone(): void
    {
        $customer = new Customer(
            name: 'John Doe',
            email: 'john@example.com',
            phone: '+243812345678'
        );

        $country = $this->resolver->resolve($customer);
        
        // Le pays devrait être détecté depuis le téléphone
        $this->assertEquals('CD', $country->getCode());
    }

    public function test_resolve_from_phone_with_uk_number(): void
    {
        $customer = new Customer(
            name: 'John Doe',
            email: 'john@example.com',
            phone: '+447712345678'
        );

        $country = $this->resolver->resolve($customer);
        
        $this->assertEquals('GB', $country->getCode());
    }

    public function test_resolve_fallback_when_no_country_detected(): void
    {
        $customer = new Customer(
            name: 'John Doe',
            email: 'john@example.com',
            phone: 'invalid-phone'
        );

        $country = $this->resolver->resolve($customer);
        
        // Doit utiliser le fallback
        $this->assertEquals('CD', $country->getCode());
    }

    public function test_parse_phone(): void
    {
        $result = $this->resolver->parsePhone('+243812345678');
        
        $this->assertEquals('812345678', $result['number']);
        $this->assertEquals('243', $result['country_code']);
    }

    public function test_parse_phone_with_uk_number(): void
    {
        $result = $this->resolver->parsePhone('+447712345678');
        
        $this->assertEquals('7712345678', $result['number']);
        $this->assertEquals('44', $result['country_code']);
    }

    public function test_parse_phone_invalid_returns_original(): void
    {
        $result = $this->resolver->parsePhone('invalid-phone');
        
        $this->assertEquals('invalid-phone', $result['number']);
        $this->assertNull($result['country_code']);
    }
}