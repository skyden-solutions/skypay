<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Tests\Unit\ValueObjects;

use PHPUnit\Framework\TestCase;
use Skyden\SkyPay\ValueObjects\Money;
use Skyden\SkyPay\Exceptions\ValidationException;

class MoneyTest extends TestCase
{
    public function test_can_create_money(): void
    {
        $money = new Money(25.50, 'USD');
        
        $this->assertEquals(25.50, $money->getAmount());
        $this->assertEquals('USD', $money->getCurrency());
    }

    public function test_cannot_create_money_with_negative_amount(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Le montant ne peut pas être négatif.');
        
        new Money(-10.00, 'USD');
    }

    public function test_cannot_create_money_with_invalid_currency(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('La devise doit être un code ISO 4217 à 3 caractères.');
        
        new Money(10.00, 'US');
    }

    public function test_can_get_amount_in_cents(): void
    {
        $money = new Money(25.50, 'USD');
        $this->assertEquals(2550, $money->getAmountInCents());
        
        $money2 = new Money(10.00, 'EUR');
        $this->assertEquals(1000, $money2->getAmountInCents());
    }

    public function test_can_create_from_cents(): void
    {
        $money = Money::fromCents(2550, 'USD');
        $this->assertEquals(25.50, $money->getAmount());
        $this->assertEquals('USD', $money->getCurrency());
    }

    public function test_can_compare_money(): void
    {
        $money1 = new Money(25.50, 'USD');
        $money2 = new Money(25.50, 'USD');
        $money3 = new Money(10.00, 'USD');
        $money4 = new Money(25.50, 'EUR');
        
        $this->assertTrue($money1->equals($money2));
        $this->assertFalse($money1->equals($money3));
        $this->assertFalse($money1->equals($money4));
    }

    public function test_can_convert_to_array(): void
    {
        $money = new Money(25.50, 'USD');
        $array = $money->toArray();
        
        $this->assertEquals([
            'amount' => 25.50,
            'currency' => 'USD',
        ], $array);
    }
}