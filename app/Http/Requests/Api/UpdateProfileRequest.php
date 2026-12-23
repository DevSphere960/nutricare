<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isPatient();
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:120'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:32'],
            /** Latest body weight; also recorded as today's weight entry. */
            'current_weight_kg' => ['sometimes', 'numeric', 'between:25,350'],
            'activity_level' => ['sometimes', 'in:sedentary,light,moderate,active,very_active'],
            /** Profile photo, max 4 MB. */
            'avatar' => ['sometimes', 'image', 'max:4096'],
        ];
    }
}
