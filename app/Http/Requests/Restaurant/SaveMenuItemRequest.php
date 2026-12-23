<?php

namespace App\Http\Requests\Restaurant;

use App\Models\Nutrient;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A dish and its nutrition declaration per serving as served (mixed dishes: the restaurant's
 * summed totals). The checks follow the "of which" structure of EU 1169/2011 Annex XV / TGK.
 */
class SaveMenuItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isRestaurant();
    }

    public function rules(): array
    {
        $restaurantId = $this->attributes->get('restaurant')->id;
        $translated = fn (int $max, bool $required = false) => [
            $required ? 'required' : 'nullable', 'string', "max:{$max}",
        ];

        return [
            'menu_category_id' => ['required', 'integer', Rule::exists('menu_categories', 'id')->where('restaurant_id', $restaurantId)->whereNull('deleted_at')],
            'name' => ['required', 'array'],
            'name.tr' => $translated(120, true),
            'name.en' => $translated(120),
            'description' => ['nullable', 'array'],
            'description.tr' => $translated(1000),
            'description.en' => $translated(1000),
            'contents' => ['nullable', 'array'],
            'contents.tr' => $translated(500),
            'contents.en' => $translated(500),
            'serving_label' => ['nullable', 'array'],
            'serving_label.tr' => $translated(60),
            'serving_label.en' => $translated(60),
            'price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'serving_size_g' => ['required', 'numeric', 'between:1,3000'],

            'energy_kcal' => ['required', 'integer', 'between:0,5000'],
            'fat_g' => ['required', 'numeric', 'between:0,500'],
            'saturates_g' => ['required', 'numeric', 'between:0,500'],
            'carbs_g' => ['required', 'numeric', 'between:0,800'],
            'sugars_g' => ['required', 'numeric', 'between:0,800'],
            'fiber_g' => ['nullable', 'numeric', 'between:0,200'],
            'protein_g' => ['required', 'numeric', 'between:0,500'],
            'salt_g' => ['required', 'numeric', 'between:0,50'],
            'nutrients' => ['nullable', 'array'],
            'nutrients.*' => ['nullable', 'numeric', 'min:0', 'max:100000'],

            'allergens' => ['nullable', 'array'],
            'allergens.*' => ['string', 'distinct', Rule::in(array_keys(config('menu.allergens')))],
            'allergen_free_confirmed' => ['boolean'],
            'dietary_tags' => ['nullable', 'array'],
            'dietary_tags.*' => ['string', 'distinct', Rule::in(array_keys(config('menu.dietary_tags')))],
            'nutrition_source' => ['required', Rule::in(array_keys(config('menu.nutrition_sources')))],
            'nutrition_reference' => ['nullable', 'string', 'max:255'],

            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_image' => ['boolean'],
            'is_available' => ['boolean'],
            'is_featured' => ['boolean'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $n = fn (string $key) => (float) $this->input($key, 0);
            $extra = collect($this->input('nutrients', []))->filter(fn ($v) => $v !== null && $v !== '');
            $optionalCodes = Nutrient::catalogue()->filter->isOptional()->pluck('code');

            foreach ($extra->keys()->diff($optionalCodes) as $code) {
                $validator->errors()->add("nutrients.{$code}", __('validation.in', ['attribute' => $code]));
            }

            if ($n('sugars_g') + (float) $extra->get('POLYL', 0) + (float) $extra->get('STARCH', 0) > $n('carbs_g')) {
                $validator->errors()->add('sugars_g', __('menu.sugars_exceed_carbs'));
            }
            if ($n('saturates_g') + (float) $extra->get('FAMS', 0) + (float) $extra->get('FAPU', 0) > $n('fat_g')) {
                $validator->errors()->add('saturates_g', __('menu.saturates_exceed_fat'));
            }

            $macros = $n('protein_g') + $n('fat_g') + $n('carbs_g') + $n('fiber_g');
            if ($macros > $n('serving_size_g')) {
                $validator->errors()->add('serving_size_g', __('menu.macros_exceed_serving', ['total' => round($macros, 1), 'serving' => $n('serving_size_g')]));
            }

            $hasAllergens = ! empty($this->input('allergens'));
            if (! $hasAllergens && ! $this->boolean('allergen_free_confirmed')) {
                $validator->errors()->add('allergens', __('menu.allergens_required'));
            } elseif ($hasAllergens && $this->boolean('allergen_free_confirmed')) {
                $validator->errors()->add('allergens', __('menu.allergens_conflict'));
            }
        }];
    }
}
