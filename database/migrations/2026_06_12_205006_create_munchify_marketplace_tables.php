<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('seller_id');
            $table->uuid('module_id');
            $table->uuid('campus_id');
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->boolean('is_negotiable')->default(false);
            $table->enum('condition', ['new', 'like_new', 'good', 'fair'])->nullable();
            $table->json('images')->nullable();
            $table->enum('status', ['active', 'sold', 'expired', 'flagged'])->default('active');
            $table->boolean('contact_whatsapp')->default(true);
            $table->integer('views_count')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('seller_id')->references('id')->on('users');
            $table->foreign('module_id')->references('id')->on('modules');
            $table->foreign('campus_id')->references('id')->on('campuses');
            $table->index('seller_id');
            $table->index(['campus_id', 'module_id']);
            $table->index('status');
        });

        Schema::create('listing_offers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('listing_id');
            $table->uuid('buyer_id');
            $table->decimal('amount', 10, 2);
            $table->text('message')->nullable();
            $table->enum('status', ['pending', 'accepted', 'rejected', 'withdrawn'])->default('pending');
            $table->timestamps();

            $table->foreign('listing_id')->references('id')->on('listings')->onDelete('cascade');
            $table->foreign('buyer_id')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listing_offers');
        Schema::dropIfExists('listings');
    }
};
