<?php

namespace App\Http\Requests\Nutritionist;

use App\Models\PushNotification;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SendNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isNutritionist();
    }

    public function rules(): array
    {
        return [
            'audience' => ['required', Rule::in(['single', 'all'])],
            'patient_id' => ['required_if:audience,single', 'nullable', 'integer'],
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:500'],
            'action_route' => ['required', Rule::in(PushNotification::ROUTES)],
        ];
    }
}
