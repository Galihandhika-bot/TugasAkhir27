<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAppSettingsRequest;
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
        abort_unless($request->user()?->isSuperAdmin(), 403);

        return view('admin.settings.edit', ['settings' => $this->settings->all()]);
    }

    public function update(UpdateAppSettingsRequest $request): RedirectResponse
    {
        $this->settings->put($request->validated());

        return redirect()
            ->route('admin.settings.edit')
            ->with('status', 'Pengaturan aplikasi disimpan.');
    }
}
