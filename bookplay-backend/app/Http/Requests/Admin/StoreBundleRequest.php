<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreBundleRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->isAdmin() === true; }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'included_description' => ['required', 'string', 'max:2000'],
            'price' => ['required', 'integer', 'min:0'],
            'room_type' => ['required_without:room_category_id', 'nullable', 'string', 'max:100'],
            'room_category_id' => ['nullable', 'integer', 'exists:room_categories,id'],
            'duration_hours' => ['required', 'integer', 'min:1', 'max:24'],
            'is_active' => ['sometimes', 'boolean'],
            'fnb_items' => ['sometimes', 'array'],
            'fnb_items.*.fnb_item_id' => ['required', 'integer', 'exists:fnb_items,id'],
            'fnb_items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ];
    }
}
