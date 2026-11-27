<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreFnbCategoryRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->isAdmin() === true; }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'unique:fnb_categories,name'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
