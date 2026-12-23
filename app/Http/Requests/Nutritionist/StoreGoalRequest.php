<?php

namespace App\Http\Requests\Nutritionist;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreGoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isNutritionist();
    }

    public function rules(): array
    {
        return [
            'calories' => ['required', 'integer', 'between:800,6000'],
            'protein_g' => ['required', 'integer', 'between:10,400'],
            'carbs_g' => ['required', 'integer', 'between:10,800'],
            'fat_g' => ['required', 'integer', 'between:10,300'],
            'water_ml' => ['required', 'integer', 'between:500,6000'],
            'meal_split' => ['required', 'array'],
            'meal_split.breakfast' => ['required', 'numeric', 'between:0,1'],
            'meal_split.lunch' => ['required', 'numeric', 'between:0,1'],
            'meal_split.dinner' => ['required', 'numeric', 'between:0,1'],
            'meal_split.snack' => ['required', 'numeric', 'between:0,1'],
            'weekly_weight_change_kg' => ['required', 'numeric', 'between:-1.5,1'],
            'active_days_target' => ['required', 'integer', 'between:0,7'],
            'weekly_compliance_target' => ['required', 'integer', 'between:10,100'],
            'effective_from' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            $sum = array_sum(array_map('floatval', (array) $this->input('meal_split', [])));
            if (abs($sum - 1) > 0.011) {
                $v->errors()->add('meal_split', 'The meal split must add up to 100% (currently '.round($sum * 100).'%).');
            }
            $macroKcal = 4 * (int) $this->input('protein_g') + 4 * (int) $this->input('carbs_g') + 9 * (int) $this->input('fat_g');
            $kcal = (int) $this->input('calories');
            if ($kcal > 0 && abs($macroKcal - $kcal) / $kcal > 0.15) {
                $v->errors()->add('calories', "Macros add up to {$macroKcal} kcal, more than 15% away from the {$kcal} kcal goal.");
            }
        }];
    }
}
