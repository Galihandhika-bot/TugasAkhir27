<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRoomCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'unique:room_categories,name,'.$this->route('room_category')->id],
            'price_per_hour' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
            'tv_size_inch' => ['nullable', 'integer', 'min:0', 'max:255'],
            'playstation_count' => ['nullable', 'integer', 'min:0', 'max:255'],
            'controller_count' => ['nullable', 'integer', 'min:0', 'max:255'],
            'seat_type' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'privacy_type' => ['sometimes', 'in:shared,private'],
            'additional_facilities' => ['nullable', 'string'],
        ];
    }
}