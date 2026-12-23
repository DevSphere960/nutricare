<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * Nutrient catalogue, keyed by FAO/INFOODS tagname. Order follows the EU 1169/2011
         * Annex XV / TGK declaration order. nrv_eu = EU Annex XIII (identical in TGK): reference
         * intakes for energy and macros, NRVs for vitamins and minerals. nrv_codex = Codex
         * CXG 2-1985 NRV-R / NRV-NCD, kept for export and research.
         * `column` names the menu_items column for nutrients stored on the item itself.
         */
        Schema::create('nutrients', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->json('name');
            $table->string('unit', 8);
            $table->enum('group', ['energy', 'fat', 'carbohydrate', 'other', 'vitamin', 'mineral']);
            $table->decimal('nrv_eu', 10, 2)->nullable();
            $table->decimal('nrv_codex', 10, 2)->nullable();
            $table->boolean('is_mandatory')->default(false);
            $table->string('column', 30)->nullable();
            $table->unsignedSmallInteger('display_order');
            $table->timestamps();
        });

        Schema::create('menu_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('menu_categories')->cascadeOnDelete();
            $table->json('name');
            $table->json('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['restaurant_id', 'parent_id', 'sort_order']);
        });

        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('menu_category_id')->constrained('menu_categories')->restrictOnDelete();
            $table->json('name');
            $table->json('description')->nullable();
            $table->json('contents')->nullable();
            $table->string('image_path')->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->decimal('serving_size_g', 7, 1);
            $table->json('serving_label')->nullable();

            // Mandatory declaration (EU/TGK Annex XV order), per serving as served.
            $table->unsignedSmallInteger('energy_kcal');
            $table->decimal('fat_g', 7, 2);
            $table->decimal('saturates_g', 7, 2);
            $table->decimal('carbs_g', 7, 2);
            $table->decimal('sugars_g', 7, 2);
            $table->decimal('fiber_g', 7, 2)->nullable();
            $table->decimal('protein_g', 7, 2);
            $table->decimal('sodium_mg', 8, 1);

            $table->json('allergens');
            $table->boolean('allergen_free_confirmed')->default(false);
            $table->json('dietary_tags')->nullable();
            $table->enum('nutrition_source', ['lab_analysis', 'recipe_calculation', 'supplier_label', 'estimate']);
            $table->string('nutrition_reference')->nullable();
            $table->timestamp('nutrition_updated_at')->nullable();

            $table->boolean('is_available')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['restaurant_id', 'menu_category_id', 'sort_order']);
        });

        Schema::create('menu_item_nutrients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('nutrient_id')->constrained()->restrictOnDelete();
            $table->decimal('amount_per_serving', 12, 3);
            $table->timestamps();

            $table->unique(['menu_item_id', 'nutrient_id']);
        });

        $this->seedNutrientCatalogue();
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_item_nutrients');
        Schema::dropIfExists('menu_items');
        Schema::dropIfExists('menu_categories');
        Schema::dropIfExists('nutrients');
    }

    private function seedNutrientCatalogue(): void
    {
        // [code, en, tr, unit, group, nrv_eu, nrv_codex, mandatory, column]
        $rows = [
            ['ENERC_KCAL', 'Energy', 'Enerji', 'kcal', 'energy', 2000, null, true, 'energy_kcal'],
            ['FAT', 'Fat', 'Yağ', 'g', 'fat', 70, null, true, 'fat_g'],
            ['FASAT', 'of which saturates', 'Doymuş yağ', 'g', 'fat', 20, 20, true, 'saturates_g'],
            ['FAMS', 'of which mono-unsaturates', 'Tekli doymamış yağ', 'g', 'fat', null, null, false, null],
            ['FAPU', 'of which polyunsaturates', 'Çoklu doymamış yağ', 'g', 'fat', null, null, false, null],
            ['CHOAVL', 'Carbohydrate', 'Karbonhidrat', 'g', 'carbohydrate', 260, null, true, 'carbs_g'],
            ['SUGAR', 'of which sugars', 'Şekerler', 'g', 'carbohydrate', 90, null, true, 'sugars_g'],
            ['POLYL', 'of which polyols', 'Polioller', 'g', 'carbohydrate', null, null, false, null],
            ['STARCH', 'of which starch', 'Nişasta', 'g', 'carbohydrate', null, null, false, null],
            ['FIBTG', 'Fibre', 'Lif', 'g', 'other', null, 25, false, 'fiber_g'],
            ['PROCNT', 'Protein', 'Protein', 'g', 'other', 50, 50, true, 'protein_g'],
            ['NACL', 'Salt', 'Tuz', 'g', 'other', 6, 5, true, 'sodium_mg'],
            ['VITA', 'Vitamin A', 'A vitamini', 'µg', 'vitamin', 800, 800, false, null],
            ['VITD', 'Vitamin D', 'D vitamini', 'µg', 'vitamin', 5, 5, false, null],
            ['VITE', 'Vitamin E', 'E vitamini', 'mg', 'vitamin', 12, 9, false, null],
            ['VITK', 'Vitamin K', 'K vitamini', 'µg', 'vitamin', 75, 60, false, null],
            ['VITC', 'Vitamin C', 'C vitamini', 'mg', 'vitamin', 80, 100, false, null],
            ['THIA', 'Thiamin', 'Tiamin', 'mg', 'vitamin', 1.1, 1.2, false, null],
            ['RIBF', 'Riboflavin', 'Riboflavin', 'mg', 'vitamin', 1.4, 1.2, false, null],
            ['NIAEQ', 'Niacin', 'Niasin', 'mg', 'vitamin', 16, 15, false, null],
            ['VITB6A', 'Vitamin B6', 'B6 vitamini', 'mg', 'vitamin', 1.4, 1.3, false, null],
            ['FOL', 'Folic acid', 'Folik asit', 'µg', 'vitamin', 200, 400, false, null],
            ['VITB12', 'Vitamin B12', 'B12 vitamini', 'µg', 'vitamin', 2.5, 2.4, false, null],
            ['BIOT', 'Biotin', 'Biyotin', 'µg', 'vitamin', 50, 30, false, null],
            ['PANTAC', 'Pantothenic acid', 'Pantotenik asit', 'mg', 'vitamin', 6, 5, false, null],
            ['K', 'Potassium', 'Potasyum', 'mg', 'mineral', 2000, 3500, false, null],
            ['CLD', 'Chloride', 'Klorür', 'mg', 'mineral', 800, null, false, null],
            ['CA', 'Calcium', 'Kalsiyum', 'mg', 'mineral', 800, 1000, false, null],
            ['P', 'Phosphorus', 'Fosfor', 'mg', 'mineral', 700, 700, false, null],
            ['MG', 'Magnesium', 'Magnezyum', 'mg', 'mineral', 375, 310, false, null],
            ['FE', 'Iron', 'Demir', 'mg', 'mineral', 14, 14, false, null],
            ['ZN', 'Zinc', 'Çinko', 'mg', 'mineral', 10, 11, false, null],
            ['CU', 'Copper', 'Bakır', 'mg', 'mineral', 1, 0.9, false, null],
            ['MN', 'Manganese', 'Manganez', 'mg', 'mineral', 2, 3, false, null],
            ['FD', 'Fluoride', 'Florür', 'mg', 'mineral', 3.5, null, false, null],
            ['SE', 'Selenium', 'Selenyum', 'µg', 'mineral', 55, 60, false, null],
            ['CR', 'Chromium', 'Krom', 'µg', 'mineral', 40, null, false, null],
            ['MO', 'Molybdenum', 'Molibden', 'µg', 'mineral', 50, 45, false, null],
            ['ID', 'Iodine', 'İyot', 'µg', 'mineral', 150, 150, false, null],
        ];

        $now = now();
        DB::table('nutrients')->insert(array_map(fn (array $r, int $i) => [
            'code' => $r[0],
            'name' => json_encode(['en' => $r[1], 'tr' => $r[2]], JSON_UNESCAPED_UNICODE),
            'unit' => $r[3],
            'group' => $r[4],
            'nrv_eu' => $r[5],
            'nrv_codex' => $r[6],
            'is_mandatory' => $r[7],
            'column' => $r[8],
            'display_order' => ($i + 1) * 10,
            'created_at' => $now,
            'updated_at' => $now,
        ], $rows, array_keys($rows)));
    }
};
