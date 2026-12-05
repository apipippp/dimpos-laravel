<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $categoryId = $this->route('category')?->id;

        return [
            'name' => [
                'required',
                'string',
                'max:60',
                Rule::unique('categories', 'name')->ignore($categoryId),
            ],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }
}
