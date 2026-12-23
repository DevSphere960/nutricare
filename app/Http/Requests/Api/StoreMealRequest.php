<?php

namespace App\Http\Requests\Api;

use App\Models\MealLog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMealRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isPatient();
    }

    public function rules(): array
    {
        return [
            /**
             * Which meal of the day this is.
             *
             * @example lunch
             */
            'meal_type' => ['required', Rule::in(MealLog::TYPES)],
            /**
             * Short name shown in the app and on the nutritionist's dashboard.
             *
             * @example Grilled chicken, bulgur pilaf, shepherd salad
             */
            'title' => ['required_without:menu_token', 'nullable', 'string', 'max:160'],
            /** ISO-8601 time the meal was eaten; defaults to now. Max 7 days back. */
            'logged_at' => ['nullable', 'date', 'before_or_equal:now', 'after:-7 days'],
            /**
             * Energy of the whole plate, in kcal.
             *
             * @example 620
             */
            'calories' => ['required_without:menu_token', 'nullable', 'integer', 'between:0,5000'],
            /**
             * Protein, in grams.
             *
             * @example 42
             */
            'protein_g' => ['required_without:menu_token', 'nullable', 'numeric', 'between:0,500'],
            /**
             * Carbohydrates, in grams.
             *
             * @example 68
             */
            'carbs_g' => ['required_without:menu_token', 'nullable', 'numeric', 'between:0,800'],
            /**
             * Fat, in grams.
             *
             * @example 18
             */
            'fat_g' => ['required_without:menu_token', 'nullable', 'numeric', 'between:0,400'],
            /** Fibre, in grams. */
            'fiber_g' => ['nullable', 'numeric', 'between:0,200'],
            /** Sodium (salt), in milligrams. */
            'sodium_mg' => ['nullable', 'integer', 'between:0,20000'],
            /** Free-text note from the patient. */
            'notes' => ['nullable', 'string', 'max:1000'],
            /** How the meal was captured. */
            'source' => ['nullable', Rule::in(['manual', 'qr_menu', 'photo'])],
            /** Meal photo (jpg, png, webp, heic), max 8 MB. */
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,heic', 'max:8192'],
            /**
             * Token of the restaurant QR menu the dishes come from (last segment of the QR URL).
             * When set, `items[].menu_item_id` + `quantity` are required and the server computes
             * title, calories and macros from the restaurant's declared values; any nutrient
             * numbers sent by the app are ignored.
             */
            'menu_token' => ['nullable', 'string', 'max:40'],
            /** Dishes picked from a QR menu. */
            'items' => ['required_with:menu_token', 'nullable', 'array', 'max:30'],
            'items.*.menu_item_id' => ['required_with:menu_token', 'nullable', 'integer'],
            'items.*.name' => ['required_without:menu_token', 'nullable', 'string', 'max:120'],
            'items.*.portion' => ['nullable', 'string', 'max:60'],
            'items.*.quantity' => ['nullable', 'numeric', 'between:0.25,10'],
            'items.*.calories' => ['nullable', 'integer', 'between:0,3000'],
            'items.*.allergens' => ['nullable', 'array'],
            'items.*.allergens.*' => ['string', 'max:40'],
        ];
    }

    protected function prepareForValidation(): void
    {
        // Multipart requests send items as a JSON string.
        if (is_string($this->input('items'))) {
            $this->merge(['items' => json_decode($this->input('items'), true)]);
        }
    }
}
