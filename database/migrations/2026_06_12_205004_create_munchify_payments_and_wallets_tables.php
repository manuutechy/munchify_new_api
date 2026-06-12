<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->enum('type', ['credit', 'debit']);
            $table->enum('source', ['topup', 'order', 'refund', 'cashback', 'referral', 'split', 'subscription']);
            $table->decimal('amount', 10, 2);
            $table->decimal('balance_before', 10, 2);
            $table->decimal('balance_after', 10, 2);
            $table->uuid('reference_id')->nullable();
            $table->string('description');
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users');
            $table->index('user_id');
            $table->index('created_at');
        });

        Schema::create('mpesa_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->uuid('reference_id')->nullable();
            $table->enum('type', ['stk_push', 'c2b', 'b2c']);
            $table->string('merchant_request_id')->nullable();
            $table->string('checkout_request_id')->unique()->nullable();
            $table->string('mpesa_receipt')->unique()->nullable();
            $table->string('phone', 20);
            $table->decimal('amount', 10, 2);
            $table->enum('status', ['pending', 'success', 'failed', 'cancelled'])->default('pending');
            $table->string('result_code', 10)->nullable();
            $table->text('result_description')->nullable();
            $table->json('raw_callback')->nullable();
            $table->string('idempotency_key')->unique()->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users');
            $table->index('checkout_request_id');
            $table->index('mpesa_receipt');
            $table->index('status');
        });

        Schema::create('split_payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('order_id');
            $table->uuid('user_id');
            $table->decimal('amount', 10, 2);
            $table->enum('method', ['mpesa', 'wallet']);
            $table->enum('status', ['pending', 'paid', 'failed'])->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users');
        });

        Schema::create('promo_codes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 50)->unique();
            $table->enum('type', ['percentage', 'flat', 'free_delivery']);
            $table->decimal('value', 10, 2);
            $table->decimal('min_order_amount', 10, 2)->default(0.00);
            $table->decimal('max_discount', 10, 2)->nullable();
            $table->integer('usage_limit')->nullable();
            $table->integer('used_count')->default(0);
            $table->integer('per_user_limit')->default(1);
            $table->timestamp('valid_from')->nullable();
            $table->timestamp('valid_until')->nullable();
            $table->uuid('module_id')->nullable();
            $table->uuid('vendor_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('module_id')->references('id')->on('modules');
            $table->foreign('vendor_id')->references('id')->on('vendors');
            $table->index('code');
            $table->index('is_active');
        });

        Schema::create('promo_code_usages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('promo_id');
            $table->uuid('user_id');
            $table->uuid('order_id');
            $table->decimal('discount', 10, 2);
            $table->timestamps();

            $table->foreign('promo_id')->references('id')->on('promo_codes')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('order_id')->references('id')->on('orders');
        });

        Schema::create('payouts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->decimal('amount', 10, 2);
            $table->enum('type', ['vendor', 'rider']);
            $table->enum('status', ['pending', 'approved', 'processing', 'completed', 'failed'])->default('pending');
            $table->string('mpesa_receipt')->nullable();
            $table->uuid('processed_by')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users');
            $table->index('user_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payouts');
        Schema::dropIfExists('promo_code_usages');
        Schema::dropIfExists('promo_codes');
        Schema::dropIfExists('split_payments');
        Schema::dropIfExists('mpesa_transactions');
        Schema::dropIfExists('wallet_transactions');
    }
};
