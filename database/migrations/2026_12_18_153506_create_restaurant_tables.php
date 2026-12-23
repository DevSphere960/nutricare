<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurants', function (Blueprint $table) {
            $table->id();
            // The single login of the restaurant (role = restaurant).
            $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete();
            $table->string('name', 160);
            $table->string('slug', 180)->unique();
            $table->json('description')->nullable();
            $table->string('cuisine', 120)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('cover_path')->nullable();
            $table->string('address')->nullable();
            $table->string('city', 80)->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('email')->nullable();
            $table->json('opening_hours')->nullable();
            $table->char('currency', 3)->default('TRY');
            $table->string('default_locale', 5)->default('tr');
            $table->boolean('show_prices')->default(true);
            $table->enum('status', ['active', 'suspended'])->default('active')->index();
            $table->string('plan', 60)->nullable();
            $table->date('plan_ends_at')->nullable();
            // The restaurant (food business operator) accepts responsibility for the declared data.
            $table->timestamp('data_declaration_accepted_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('restaurant_qr_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->string('label', 80);
            $table->string('token', 40)->unique();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('scans_count')->default(0);
            $table->timestamp('last_scanned_at')->nullable();
            $table->timestamps();
        });

        Schema::create('menu_scan_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('qr_code_id')->nullable()->constrained('restaurant_qr_codes')->nullOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('channel', ['web', 'app']);
            $table->string('locale', 5)->nullable();
            $table->char('ip_hash', 64)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['restaurant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_scan_events');
        Schema::dropIfExists('restaurant_qr_codes');
        Schema::dropIfExists('restaurants');
    }
};
