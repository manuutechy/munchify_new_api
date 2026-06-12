<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('order_number', 20)->unique();
            $table->uuid('customer_id');
            $table->uuid('vendor_id');
            $table->uuid('rider_id')->nullable();
            $table->uuid('address_id');
            $table->uuid('group_order_id')->nullable();
            $table->enum('status', [
                'pending', 'confirmed', 'preparing',
                'ready', 'picked_up', 'arriving',
                'delivered', 'cancelled', 'disputed'
            ])->default('pending');
            $table->enum('type', ['instant', 'scheduled'])->default('instant');
            $table->timestamp('scheduled_at')->nullable();
            $table->decimal('subtotal', 10, 2);
            $table->decimal('delivery_fee', 10, 2)->default(0.00);
            $table->decimal('discount_amount', 10, 2)->default(0.00);
            $table->decimal('total_amount', 10, 2);
            $table->string('promo_code', 50)->nullable();
            $table->boolean('is_plus_order')->default(false);
            $table->enum('payment_method', ['mpesa', 'wallet', 'split'])->default('mpesa');
            $table->enum('payment_status', ['pending', 'paid', 'failed', 'refunded'])->default('pending');
            $table->text('special_instructions')->nullable();
            $table->timestamp('estimated_delivery')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('customer_id')->references('id')->on('users');
            $table->foreign('vendor_id')->references('id')->on('vendors');
            $table->foreign('rider_id')->references('id')->on('users');
            $table->foreign('address_id')->references('id')->on('addresses');
            $table->index('customer_id');
            $table->index('vendor_id');
            $table->index('rider_id');
            $table->index('status');
            $table->index('created_at');
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('order_id');
            $table->uuid('product_id');
            $table->string('name');
            $table->decimal('price', 10, 2);
            $table->integer('quantity');
            $table->json('options')->nullable();
            $table->text('special_note')->nullable();
            $table->decimal('subtotal', 10, 2);

            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products');
            $table->index('order_id');
        });

        Schema::create('order_status_history', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('order_id');
            $table->string('status', 50);
            $table->text('note')->nullable();
            $table->uuid('changed_by')->nullable();
            $table->timestamps();

            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            $table->index('order_id');
        });

        Schema::create('group_orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('initiated_by');
            $table->uuid('vendor_id');
            $table->enum('status', ['open', 'locked', 'placed', 'cancelled'])->default('open');
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->foreign('initiated_by')->references('id')->on('users');
            $table->foreign('vendor_id')->references('id')->on('vendors');
        });

        Schema::create('group_order_participants', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('group_order_id');
            $table->uuid('user_id');
            $table->uuid('order_id')->nullable();
            $table->timestamps();

            $table->foreign('group_order_id')->references('id')->on('group_orders')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_order_participants');
        Schema::dropIfExists('group_orders');
        Schema::dropIfExists('order_status_history');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
