<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Laravel\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $table = 'skypay_products';

    protected $fillable = [
        'slug',
        'name',
        'chariow_product_id',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];
}