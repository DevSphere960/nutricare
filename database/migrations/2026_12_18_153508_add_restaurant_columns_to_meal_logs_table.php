<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meal_logs', function (Blueprint $table) {
            $table->foreignId('restaurant_id')->nullable()->after('source')->constrained()->nullOnDelete();
            // Snapshot of optional nutrient totals (INFOODS code => amount) at logging time.
            $table->json('micronutrients')->nullable()->after('sodium_mg');
        });
    }

    public function down(): void
    {
        Schema::table('meal_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('restaurant_id');
            $table->dropColumn('micronutrients');
        });
    }
};
