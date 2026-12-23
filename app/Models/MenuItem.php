<?php

namespace App\Models;

use Database\Factories\MenuItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Spatie\Translatable\HasTranslations;

/**
 * A dish. Nutrient values are the restaurant's declared totals for one serving as served
 * (mixed dishes included). Mandatory EU/TGK nutrients are columns; optional ones are in
 * menu_item_nutrients.
 */
class MenuItem extends Model
{
    /** @use HasFactory<MenuItemFactory> */
    use HasFactory, HasTranslations, SoftDeletes;

    /** @var array<int, string> */
    public array $translatable = ['name', 'description', 'contents', 'serving_label'];

    protected $fillable = [
        'restaurant_id', 'menu_category_id', 'name', 'description', 'contents', 'image_path', 'price',
        'serving_size_g', 'serving_label', 'energy_kcal', 'fat_g', 'saturates_g', 'carbs_g', 'sugars_g',
        'fiber_g', 'protein_g', 'sodium_mg', 'allergens', 'allergen_free_confirmed', 'dietary_tags',
        'nutrition_source', 'nutrition_reference', 'nutrition_updated_at', 'is_available', 'is_featured',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'float',
            'serving_size_g' => 'float',
            'energy_kcal' => 'integer',
            'fat_g' => 'float',
            'saturates_g' => 'float',
            'carbs_g' => 'float',
            'sugars_g' => 'float',
            'fiber_g' => 'float',
            'protein_g' => 'float',
            'sodium_mg' => 'float',
            'allergens' => 'array',
            'allergen_free_confirmed' => 'boolean',
            'dietary_tags' => 'array',
            'nutrition_updated_at' => 'datetime',
            'is_available' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MenuCategory::class, 'menu_category_id');
    }

    public function nutrients(): BelongsToMany
    {
        return $this->belongsToMany(Nutrient::class, 'menu_item_nutrients')
            ->withPivot('amount_per_serving')
            ->withTimestamps();
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }

    public function saltG(): float
    {
        return $this->sodium_mg * config('menu.salt_per_sodium') / 1000;
    }

    /**
     * Relative gap between declared energy and the Annex XIV (Atwater) estimate,
     * e.g. 0.22 = declared kcal is 22 % away from 4P + 4C + 9F + 2Fibre.
     */
    public function energyDeviation(): ?float
    {
        $estimate = $this->energyEstimate();

        if ($estimate <= 0) {
            return $this->energy_kcal > 0 ? 1.0 : null;
        }

        return round(abs($this->energy_kcal - $estimate) / $estimate, 3);
    }

    /** kcal from 4P + 4C + 9F + 2Fibre (EU 1169/2011 Annex XIV). */
    public function energyEstimate(): float
    {
        $estimate = 0.0;
        foreach (config('menu.energy_factors') as $column => $kcalPerGram) {
            $estimate += (float) ($this->{$column} ?? 0) * $kcalPerGram;
        }

        return $estimate;
    }

    public function hasEnergyWarning(): bool
    {
        $deviation = $this->energyDeviation();
        $estimate = $this->energyEstimate();

        return $deviation !== null
            && $deviation > config('menu.energy_tolerance')
            && abs($this->energy_kcal - $estimate) > config('menu.energy_tolerance_kcal');
    }

    /** Allergen information is complete when allergens are listed or "none of the 14" was confirmed. */
    public function allergensDeclared(): bool
    {
        return ! empty($this->allergens) || $this->allergen_free_confirmed;
    }
}
