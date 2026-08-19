<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Tests\Unit\ValueObjects;

use PHPUnit\Framework\TestCase;
use Skyden\SkyPay\ValueObjects\Customer;
use Skyden\SkyPay\Exceptions\ValidationException;

class CustomerTest extends TestCase
{
    public function test_can_create_customer(): void
    {
        $customer = new Customer(
            name: 'John Doe',
            email: 'john@example.com',
            phone: '+243812345678',
            country: 'CD'
        );
        
        $this->assertEquals('John Doe', $customer->getName());
        $this->assertEquals('john@example.com', $customer->getEmail());
        $this->assertEquals('+243812345678', $customer->getPhone());
        $this->assertEquals('CD', $customer->getCountry());
    }

    public function test_customer_country_is_optional(): void
    {
        $customer = new Customer(
            name: 'John Doe',
            email: 'john@example.com',
            phone: '+243812345678'
        );
        
        $this->assertNull($customer->getCountry());
    }

    public function test_cannot_create_customer_without_name(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Le nom du client est requis.');
        
        new Customer(
            name: '',
            email: 'john@example.com',
            phone: '+243812345678'
        );
    }

    public function test_cannot_create_customer_with_invalid_email(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('L\'email du client est invalide.');
        
        new Customer(
            name: 'John Doe',
            email: 'invalid-email',
            phone: '+243812345678'
        );
    }

    public function test_cannot_create_customer_without_phone(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Le téléphone du client est requis.');
        
        new Customer(
            name: 'John Doe',
            email: 'john@example.com',
            phone: ''
        );
    }

    public function test_cannot_create_customer_with_invalid_country(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Le pays doit être un code ISO 3166-1 alpha-2.');
        
        new Customer(
            name: 'John Doe',
            email: 'john@example.com',
            phone: '+243812345678',
            country: 'COD'
        );
    }
}