<?php

namespace App\Http\Requests\QrMenu;

use App\Models\MealLog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Dishes picked on the web QR menu. Nutrient values are never accepted from the client. */
class BasketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isPatient();
    }

    public function rules(): array
    {
        return [
            'meal_type' => ['required', Rule::in(MealLog::TYPES)],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.menu_item_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'numeric', 'between:0.25,10'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
