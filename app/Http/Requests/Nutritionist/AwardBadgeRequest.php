<?php

namespace App\Http\Requests\Nutritionist;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AwardBadgeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isNutritionist();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'description' => ['required', 'string', 'max:200'],
            'icon' => ['required', Rule::in(['award', 'star', 'heart', 'leaf', 'flame', 'droplet', 'dumbbell', 'target', 'trophy', 'sparkles'])],
            'color' => ['required', Rule::in(['emerald', 'teal', 'amber', 'rose', 'sky', 'violet', 'slate'])],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
