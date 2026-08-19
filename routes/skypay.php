<?php

use Illuminate\Support\Facades\Route;
use Skyden\SkyPay\Laravel\Http\Controllers\WebhookController;

Route::post('/skypay/webhook/chariow', WebhookController::class)
    ->name('skypay.webhook.chariow');
