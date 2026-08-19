<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Tests\Unit\Enums;

use PHPUnit\Framework\TestCase;
use Skyden\SkyPay\Enums\PaymentStatus;

class PaymentStatusTest extends TestCase
{
    public function test_all_returns_all_statuses(): void
    {
        $statuses = PaymentStatus::all();
        
        $this->assertCount(5, $statuses);
        $this->assertContains('pending', $statuses);
        $this->assertContains('paid', $statuses);
        $this->assertContains('failed', $statuses);
        $this->assertContains('cancelled', $statuses);
        $this->assertContains('expired', $statuses);
    }

    public function test_is_terminal(): void
    {
        $this->assertTrue(PaymentStatus::PAID->isTerminal());
        $this->assertTrue(PaymentStatus::FAILED->isTerminal());
        $this->assertTrue(PaymentStatus::CANCELLED->isTerminal());
        $this->assertTrue(PaymentStatus::EXPIRED->isTerminal());
        $this->assertFalse(PaymentStatus::PENDING->isTerminal());
    }

    public function test_is_successful(): void
    {
        $this->assertTrue(PaymentStatus::PAID->isSuccessful());
        $this->assertFalse(PaymentStatus::PENDING->isSuccessful());
        $this->assertFalse(PaymentStatus::FAILED->isSuccessful());
        $this->assertFalse(PaymentStatus::CANCELLED->isSuccessful());
    }

    public function test_is_pending(): void
    {
        $this->assertTrue(PaymentStatus::PENDING->isPending());
        $this->assertFalse(PaymentStatus::PAID->isPending());
        $this->assertFalse(PaymentStatus::FAILED->isPending());
    }
}