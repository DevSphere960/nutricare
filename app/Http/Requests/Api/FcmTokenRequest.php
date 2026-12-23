<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class FcmTokenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isPatient();
    }

    public function rules(): array
    {
        return [
            /** Token from FirebaseMessaging.instance.getToken(). */
            'token' => ['required', 'string', 'min:20', 'max:512'],
            'platform' => ['required', 'in:android,ios,web'],
        ];
    }
}
