<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreFnbItemRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->isAdmin() === true; }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:fnb_categories,id'],
            'fnb_category_id' => ['sometimes', 'integer', 'exists:fnb_categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'integer', 'min:0'],
            'quantity' => ['required', 'integer', 'min:0', 'max:9999'],
            'is_available' => ['sometimes', 'boolean'],
        ];
    }

    public function prepareForValidation(): void
    {
        if (!$this->filled('category_id') && $this->filled('fnb_category_id')) {
            $this->merge(['category_id' => $this->input('fnb_category_id')]);
        }
    }

}
