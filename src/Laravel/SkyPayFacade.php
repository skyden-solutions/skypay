<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Laravel;

use Illuminate\Support\Facades\Facade;
use Skyden\SkyPay\SkyPay;

/**
 * @method static \Skyden\SkyPay\Checkout\CheckoutManager checkout()
 * @method static \Skyden\SkyPay\Payment\PaymentManager payment()
 * @method static \Skyden\SkyPay\Webhook\WebhookHandler webhook()
 *
 * @see \Skyden\SkyPay\SkyPay
 */
class SkyPayFacade extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'skypay';
    }
}