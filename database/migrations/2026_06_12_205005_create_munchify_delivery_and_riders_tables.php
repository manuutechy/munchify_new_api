<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rider_profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->unique();
            $table->enum('vehicle_type', ['bodaboda', 'bicycle', 'foot']);
            $table->string('id_number', 20);
            $table->json('documents')->nullable();
            $table->uuid('zone_id')->nullable();
            $table->boolean('is_online')->default(false);
            $table->decimal('current_lat', 10, 8)->nullable();
            $table->decimal('current_lng', 11, 8)->nullable();
            $table->timestamp('last_location_at')->nullable();
            $table->decimal('rating', 3, 2)->default(0.00);
            $table->integer('total_deliveries')->default(0);
            $table->decimal('acceptance_rate', 5, 2)->default(100.00);
            $table->decimal('completion_rate', 5, 2)->default(100.00);
            $table->decimal('on_time_rate', 5, 2)->default(100.00);
            $table->decimal('earnings_today', 10, 2)->default(0.00);
            $table->decimal('earnings_week', 10, 2)->default(0.00);
            $table->decimal('earnings_total', 10, 2)->default(0.00);
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('zone_id')->references('id')->on('zones');
            $table->index('is_online');
            $table->index(['current_lat', 'current_lng']);
        });

        Schema::create('deliveries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('order_id')->unique();
            $table->uuid('rider_id')->nullable();
            $table->enum('status', [
                'pending', 'assigned', 'heading_to_vendor',
                'at_vendor', 'heading_to_customer',
                'delivered', 'failed'
            ])->default('pending');
            $table->decimal('pickup_lat', 10, 8)->nullable();
            $table->decimal('pickup_lng', 11, 8)->nullable();
            $table->decimal('dropoff_lat', 10, 8)->nullable();
            $table->decimal('dropoff_lng', 11, 8)->nullable();
            $table->decimal('distance_km', 8, 3)->nullable();
            $table->integer('estimated_minutes')->nullable();
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->string('proof_photo_url', 500)->nullable();
            $table->decimal('rider_earnings', 10, 2)->default(0.00);
            $table->timestamps();

            $table->foreign('order_id')->references('id')->on('orders');
            $table->foreign('rider_id')->references('id')->on('users');
            $table->index('rider_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deliveries');
        Schema::dropIfExists('rider_profiles');
    }
};
