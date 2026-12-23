<?php

namespace App\Http\Requests\Nutritionist;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:32'],
        ];

        if ($this->user()->isNutritionist()) {
            $rules += [
                'title' => ['nullable', 'string', 'max:120'],
                'specialization' => ['required', 'string', 'max:120'],
                'bio' => ['nullable', 'string', 'max:3000'],
                'clinic_name' => ['nullable', 'string', 'max:160'],
                'clinic_address' => ['nullable', 'string', 'max:255'],
                'specializations' => ['nullable', 'array', 'max:12'],
                'specializations.*' => ['string', 'max:60'],
                'qualifications' => ['nullable', 'array', 'max:12'],
                'qualifications.*.degree' => ['required', 'string', 'max:120'],
                'qualifications.*.institution' => ['required', 'string', 'max:160'],
                'qualifications.*.year' => ['nullable', 'integer', 'between:1950,2100'],
                'consultation_hours' => ['nullable', 'array'],
                'consultation_hours.*.day' => ['required', Rule::in(['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'])],
                'consultation_hours.*.enabled' => ['required', 'boolean'],
                'consultation_hours.*.from' => ['nullable', 'date_format:H:i'],
                'consultation_hours.*.to' => ['nullable', 'date_format:H:i'],
            ];
        }

        return $rules;
    }

    /** An open day must close after it opens. */
    public function after(): array
    {
        return [function (Validator $validator) {
            foreach ((array) $this->input('consultation_hours', []) as $i => $h) {
                if (! empty($h['enabled']) && ! empty($h['from']) && ! empty($h['to']) && $h['to'] <= $h['from']) {
                    $validator->errors()->add("consultation_hours.{$i}.to", 'The closing time must be after the opening time.');
                }
            }
        }];
    }
}
