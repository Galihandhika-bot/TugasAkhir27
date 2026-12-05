<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AppSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pengaturan aplikasi (PRD Admin §16): informasi usaha, kontak CS, dan teks
 * kebijakan yang tampil di aplikasi pelanggan.
 *
 * Hanya super admin (pengaturan berlaku untuk semua cabang). Aturan yang
 * mengubah perhitungan uang (pajak, deposit, buffer) tidak ada di sini karena
 * masih menunggu keputusan bisnis.
 */
class SettingController extends Controller
{
    public function __construct(private readonly AppSettings $settings)
    {
    }

    public function edit(Request $request): View
    {
        $this->authorizeSuperAdmin($request);

        return view('admin.settings.edit', ['settings' => $this->settings->all()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);

        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:80'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'contact_email' => ['nullable', 'email', 'max:120'],
            'cancellation_policy' => ['nullable', 'string', 'max:1000'],
            'checkin_policy' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->settings->put($validated);

        return redirect()
            ->route('admin.settings.edit')
            ->with('status', 'Pengaturan aplikasi disimpan.');
    }

    private function authorizeSuperAdmin(Request $request): void
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);
    }
}
