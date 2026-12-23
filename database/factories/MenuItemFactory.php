<?php

namespace Database\Factories;

use App\Models\MenuCategory;
use App\Models\MenuItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MenuItem>
 */
class MenuItemFactory extends Factory
{
    /**
     * Values of a realistic mixed dish (chicken shish with bulgur pilaf, 350 g) that pass the energy check.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'restaurant_id' => fn (array $attributes) => MenuCategory::find($attributes['menu_category_id'])->restaurant_id,
            'menu_category_id' => MenuCategory::factory(),
            'name' => ['tr' => 'Tavuk şiş, bulgur pilavı', 'en' => 'Chicken shish with bulgur pilaf'],
            'price' => 320,
            'serving_size_g' => 350,
            'energy_kcal' => 560,
            'fat_g' => 16,
            'saturates_g' => 4,
            'carbs_g' => 52,
            'sugars_g' => 4,
            'fiber_g' => 6,
            'protein_g' => 46,
            'sodium_mg' => 900,
            'allergens' => ['gluten'],
            'dietary_tags' => ['halal'],
            'nutrition_source' => 'recipe_calculation',
            'nutrition_updated_at' => now(),
            'is_available' => true,
        ];
    }
}
