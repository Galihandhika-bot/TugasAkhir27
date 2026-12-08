<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** Tanggal tutup (B4) — validasi bersama web dan API. */
class StoreClosureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            // 0 = semua cabang (super admin), null = cabang aktif.
            'branch_id' => ['nullable', 'integer', 'min:0'],
            'reason' => ['nullable', 'string', 'max:120'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'date' => 'tanggal',
            'room_id' => 'ruangan',
            'branch_id' => 'cabang',
            'reason' => 'alasan',
        ];
    }
}
