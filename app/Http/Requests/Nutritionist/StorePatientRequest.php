<?php

namespace App\Http\Requests\Nutritionist;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isNutritionist();
    }

    public function rules(): array
    {
        $patient = $this->route('patient');

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($patient?->id)],
            'phone' => ['nullable', 'string', 'max:32'],
            'age' => ['required', 'integer', 'between:12,110'],
            'gender' => ['required', Rule::in(['female', 'male', 'other'])],
            'height_cm' => ['required', 'numeric', 'between:100,250'],
            'current_weight_kg' => ['required', 'numeric', 'between:25,350'],
            'target_weight_kg' => ['required', 'numeric', 'between:25,350'],
            'activity_level' => ['required', Rule::in(['sedentary', 'light', 'moderate', 'active', 'very_active'])],
            'allergies' => ['nullable', 'string', 'max:1000'],
            'dietary_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
