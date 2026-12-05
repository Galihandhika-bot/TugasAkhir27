<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Pengaturan aplikasi (PRD Admin §16) — validasi bersama web dan API.
 *
 * Hanya super admin: pengaturan berlaku untuk semua cabang.
 */
class UpdateAppSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'business_name' => ['required', 'string', 'max:80'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'contact_email' => ['nullable', 'email', 'max:120'],
            'cancellation_policy' => ['nullable', 'string', 'max:1000'],
            'checkin_policy' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'business_name' => 'nama usaha',
            'contact_phone' => 'nomor kontak',
            'contact_email' => 'email kontak',
            'cancellation_policy' => 'kebijakan pembatalan',
            'checkin_policy' => 'kebijakan check-in',
        ];
    }
}
