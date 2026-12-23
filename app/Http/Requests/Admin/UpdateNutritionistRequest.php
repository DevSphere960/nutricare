<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateNutritionistRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        $user = $this->route('nutritionist');

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:32'],
            'license_number' => ['required', 'string', 'max:64', Rule::unique('nutritionist_profiles', 'license_number')->ignore($user->nutritionistProfile?->id)],
            'specialization' => ['required', 'string', 'max:120'],
            'title' => ['nullable', 'string', 'max:120'],
            'status' => ['required', Rule::in(['active', 'suspended'])],
        ];
    }
}
