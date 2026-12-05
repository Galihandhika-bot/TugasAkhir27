<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Ubah jadwal booking oleh admin. Durasi tidak diubah (harga room/paket tetap),
 * dan aturan ketersediaan diperiksa di BookingActions::reschedule().
 */
class RescheduleBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'booking_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'booking_date.after_or_equal' => 'Tanggal baru tidak boleh di masa lalu.',
            'start_time.date_format' => 'Jam mulai harus berformat HH:MM.',
        ];
    }
}
