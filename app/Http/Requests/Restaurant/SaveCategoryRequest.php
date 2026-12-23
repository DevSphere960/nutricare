<?php

namespace App\Http\Requests\Restaurant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isRestaurant();
    }

    public function rules(): array
    {
        $restaurantId = $this->attributes->get('restaurant')->id;

        return [
            'name' => ['required', 'array'],
            'name.tr' => ['required', 'string', 'max:80'],
            'name.en' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'array'],
            'description.tr' => ['nullable', 'string', 'max:300'],
            'description.en' => ['nullable', 'string', 'max:300'],
            // Only main categories can be parents, so the tree stays two levels deep.
            'parent_id' => ['nullable', 'integer', Rule::exists('menu_categories', 'id')
                ->where('restaurant_id', $restaurantId)->whereNull('parent_id')->whereNull('deleted_at')],
            'is_active' => ['boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $category = $this->route('category')
                    ? $this->attributes->get('restaurant')->categories()->find($this->route('category'))
                    : null;
                if (! $category || ! $this->filled('parent_id')) {
                    return;
                }
                if ((int) $this->input('parent_id') === $category->id || $category->children()->exists()) {
                    $validator->errors()->add('parent_id', __('menu.category_depth'));
                }
            },
        ];
    }
}
