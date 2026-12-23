<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nutritionist_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('license_number', 64)->unique();
            $table->string('specialization', 120);
            $table->string('title', 120)->nullable();
            $table->text('bio')->nullable();
            $table->json('qualifications')->nullable();
            $table->json('specializations')->nullable();
            $table->json('consultation_hours')->nullable();
            $table->string('clinic_name', 160)->nullable();
            $table->string('clinic_address')->nullable();
            $table->timestamps();
        });

        Schema::create('patient_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('nutritionist_id')->constrained('users')->restrictOnDelete();
            $table->unsignedTinyInteger('age');
            $table->enum('gender', ['female', 'male', 'other']);
            $table->decimal('height_cm', 5, 1);
            $table->decimal('starting_weight_kg', 5, 1);
            $table->decimal('current_weight_kg', 5, 1);
            $table->decimal('target_weight_kg', 5, 1);
            $table->enum('activity_level', ['sedentary', 'light', 'moderate', 'active', 'very_active'])->default('light');
            $table->text('allergies')->nullable();
            $table->text('dietary_notes')->nullable();
            $table->timestamp('last_meal_logged_at')->nullable();
            $table->timestamps();

            $table->index(['nutritionist_id', 'last_meal_logged_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_profiles');
        Schema::dropIfExists('nutritionist_profiles');
    }
};
