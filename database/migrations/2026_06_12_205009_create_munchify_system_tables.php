<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feature_flags', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('key', 100)->unique();
            $table->boolean('is_enabled')->default(false);
            $table->uuid('campus_id')->nullable();
            $table->json('config')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->timestamps();

            $table->foreign('campus_id')->references('id')->on('campuses');
            $table->index('key');
        });

        Schema::create('admin_roles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->unique();
            $table->enum('role', ['super_admin', 'support', 'finance']);
            $table->json('permissions')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_roles');
        Schema::dropIfExists('feature_flags');
    }
};
