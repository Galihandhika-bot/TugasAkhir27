<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * B3: booking walk-in dari kasir. Pemilik booking boleh akun yang sudah ada
 * (lewat email/telepon) atau tamu baru (nama wajib).
 */
class StoreWalkInBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'min:2', 'max:60'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'customer_email' => ['nullable', 'email', 'max:120'],
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'booking_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'duration_hours' => ['required', 'integer', 'min:1', 'max:12'],
            'payment_status' => ['required', 'in:paid,pending'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'check_in_now' => ['nullable', 'boolean'],
            'items' => ['array'],
            'items.*.fnb_item_id' => ['required', 'integer', 'exists:fnb_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:0', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'customer_name.required' => 'Isi nama pelanggan walk-in.',
            'room_id.required' => 'Pilih ruangan.',
            'booking_date.date_format' => 'Tanggal harus berformat YYYY-MM-DD.',
            'start_time.date_format' => 'Jam mulai harus berformat HH:MM.',
        ];
    }
}
