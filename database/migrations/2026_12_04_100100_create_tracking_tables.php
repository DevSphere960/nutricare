<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('set_by')->nullable()->constrained('users')->nullOnDelete();

            // Daily goals
            $table->unsignedSmallInteger('calories');
            $table->unsignedSmallInteger('protein_g');
            $table->unsignedSmallInteger('carbs_g');
            $table->unsignedSmallInteger('fat_g');
            $table->unsignedSmallInteger('water_ml');

            // Meal-level split of the daily energy goal (fractions, sum = 1)
            $table->json('meal_split');

            // Weekly goals
            $table->decimal('weekly_weight_change_kg', 4, 2);
            $table->unsignedTinyInteger('active_days_target');
            $table->unsignedTinyInteger('weekly_compliance_target');

            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->date('effective_from');
            $table->timestamps();

            $table->index(['patient_id', 'is_active']);
            $table->index(['patient_id', 'effective_from']);
        });

        Schema::create('meal_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('users')->cascadeOnDelete();
            $table->enum('meal_type', ['breakfast', 'lunch', 'dinner', 'snack']);
            $table->dateTime('logged_at');
            $table->string('title', 160);
            $table->text('notes')->nullable();
            $table->string('photo_path')->nullable();
            $table->unsignedSmallInteger('calories');
            $table->decimal('protein_g', 6, 1);
            $table->decimal('carbs_g', 6, 1);
            $table->decimal('fat_g', 6, 1);
            $table->decimal('fiber_g', 6, 1)->nullable();
            $table->unsignedSmallInteger('sodium_mg')->nullable();
            $table->json('items')->nullable();
            $table->enum('source', ['manual', 'qr_menu', 'photo'])->default('manual');
            $table->enum('zone', ['green', 'yellow', 'red'])->index();
            $table->json('zone_reasons')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['patient_id', 'logged_at']);
            $table->index(['patient_id', 'meal_type', 'logged_at']);
            $table->index(['patient_id', 'zone', 'logged_at']);
        });

        Schema::create('water_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('users')->cascadeOnDelete();
            $table->date('logged_on');
            $table->unsignedSmallInteger('amount_ml');
            $table->timestamps();

            $table->index(['patient_id', 'logged_on']);
        });

        Schema::create('weight_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('users')->cascadeOnDelete();
            $table->date('recorded_on');
            $table->decimal('weight_kg', 5, 1);
            $table->timestamps();

            $table->unique(['patient_id', 'recorded_on']);
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('users')->cascadeOnDelete();
            $table->date('performed_on');
            $table->string('activity_type', 60);
            $table->unsignedSmallInteger('duration_min');
            $table->timestamps();

            $table->index(['patient_id', 'performed_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('weight_entries');
        Schema::dropIfExists('water_logs');
        Schema::dropIfExists('meal_logs');
        Schema::dropIfExists('patient_goals');
    }
};
