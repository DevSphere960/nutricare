<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class SendMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            /** Message text. Required unless an attachment is sent. */
            'body' => ['required_without:attachment', 'nullable', 'string', 'max:4000'],
            /** PDF, image or office document up to 10 MB. */
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx,txt', 'max:10240'],
        ];
    }
}
