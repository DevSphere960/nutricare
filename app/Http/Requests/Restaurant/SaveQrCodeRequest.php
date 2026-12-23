<?php

namespace App\Http\Requests\Restaurant;

use Illuminate\Foundation\Http\FormRequest;

class SaveQrCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isRestaurant();
    }

    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:80'],
            'is_active' => ['boolean'],
        ];
    }
}
