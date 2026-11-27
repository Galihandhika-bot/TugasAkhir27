<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class RescheduleBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'booking_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
        ];
    }

    public function messages(): array
    {
        return [
            'booking_date.required' => 'Tanggal booking baru wajib diisi.',
            'booking_date.date_format' => 'Format tanggal booking baru tidak valid.',
            'start_time.required' => 'Jam mulai baru wajib diisi.',
            'start_time.date_format' => 'Format jam mulai baru tidak valid.',
        ];
    }
}