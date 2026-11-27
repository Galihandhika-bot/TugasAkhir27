<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required_without:room_category_id', 'nullable', 'string', 'max:100'],
            'room_category_id' => ['nullable', 'integer', 'exists:room_categories,id'],
            'price_per_hour' => ['required', 'integer', 'min:0'],
            'quantity' => ['required', 'integer', 'min:0', 'max:999'],
            'status' => ['required', 'in:Available,Maintenance,Unavailable'],
            'is_closed' => ['sometimes', 'boolean'],
        ];
    }
}
