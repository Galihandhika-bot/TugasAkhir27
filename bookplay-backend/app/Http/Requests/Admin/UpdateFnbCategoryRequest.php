<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFnbCategoryRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->isAdmin() === true; }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'unique:fnb_categories,name,'.$this->route('category')->id],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
