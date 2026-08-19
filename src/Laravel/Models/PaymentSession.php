<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Laravel\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentSession extends Model
{
    protected $table = 'skypay_payment_sessions';

    protected $fillable = [
        'reference',
        'product_id',
        'provider',
        'provider_payment_id',
        'customer_email',
        'country',
        'amount',
        'currency',
        'status',
        'metadata',
        'checkout_url',
        'expires_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'amount' => 'float',
        'expires_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}