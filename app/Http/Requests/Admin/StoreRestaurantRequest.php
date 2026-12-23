<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRestaurantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'cuisine' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'contact_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($this->accountId())],
            'default_locale' => ['required', Rule::in(config('menu.locales'))],
            'plan' => ['nullable', 'string', 'max:60'],
            'plan_ends_at' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['active', 'suspended'])],
        ];
    }

    /** The restaurant's login account when updating; null when creating. */
    protected function accountId(): ?int
    {
        return null;
    }
}
