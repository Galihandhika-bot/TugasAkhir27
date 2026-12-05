<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Ubah daftar F&B booking. Kirim hanya baris yang berubah; `quantity = 0`
 * menghapus item dan mengembalikan stoknya.
 */
class UpdateBookingItemsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'items' => ['present', 'array'],
            'items.*.fnb_item_id' => ['required', 'integer', 'exists:fnb_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:0', 'max:100'],
        ];
    }
}
