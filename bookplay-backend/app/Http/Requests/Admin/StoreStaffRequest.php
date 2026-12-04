<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Tambah akun staf (admin cabang / super admin) — dipakai web dan API
 * supaya aturan validasi tidak bercabang dua (A1/A6).
 */
class StoreStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in(['admin', 'super_admin'])],
            'branch_id' => [
                Rule::requiredIf($this->input('role') === 'admin'),
                'nullable', 'integer', Rule::exists('branches', 'id'),
            ],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'nama',
            'email' => 'email',
            'role' => 'peran',
            'branch_id' => 'cabang',
        ];
    }
}
