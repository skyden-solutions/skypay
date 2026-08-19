<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skypay_payment_sessions', function (Blueprint $table) {
            $table->id();
            $table->uuid('reference')->unique();
            $table->foreignId('product_id')->constrained('skypay_products');
            $table->string('provider');
            $table->string('provider_payment_id')->nullable();
            $table->string('customer_email');
            $table->string('country', 2);
            $table->decimal('amount', 15, 2);
            $table->string('currency', 3);
            $table->string('status');
            $table->json('metadata')->nullable();
            $table->string('checkout_url')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index('reference');
            $table->index('provider_payment_id');
            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skypay_payment_sessions');
    }
};