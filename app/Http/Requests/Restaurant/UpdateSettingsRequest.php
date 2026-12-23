<?php

namespace App\Http\Requests\Restaurant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isRestaurant();
    }

    public function rules(): array
    {
        return [
            'description' => ['nullable', 'array'],
            'description.tr' => ['nullable', 'string', 'max:1000'],
            'description.en' => ['nullable', 'string', 'max:1000'],
            'opening_hours' => ['nullable', 'array'],
            'opening_hours.tr' => ['nullable', 'string', 'max:200'],
            'opening_hours.en' => ['nullable', 'string', 'max:200'],
            'cuisine' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'default_locale' => ['required', Rule::in(config('menu.locales'))],
            'show_prices' => ['boolean'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_logo' => ['boolean'],
            'remove_cover' => ['boolean'],
        ];
    }
}
