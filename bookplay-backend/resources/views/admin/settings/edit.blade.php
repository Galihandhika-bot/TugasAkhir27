@extends('layouts.admin')
@section('title', 'Pengaturan aplikasi')
@section('breadcrumb_eyebrow', 'Pengaturan · Aplikasi')

@section('content')
    <x-page-header
        title="Pengaturan aplikasi"
        subtitle="Informasi usaha dan kebijakan yang tampil di aplikasi pelanggan. Pengaturan ini berlaku untuk semua cabang."
        :breadcrumb="['Pengaturan' => null, 'Aplikasi' => null]"
    >
        <x-slot:actions>
            <x-badge variant="info">Super admin</x-badge>
        </x-slot:actions>
    </x-page-header>

    @if (session('status'))
        <x-card class="mb-5">
            <p class="text-sm text-text-secondary">{{ session('status') }}</p>
        </x-card>
    @endif

    <form method="post" action="{{ route('admin.settings.update') }}" class="grid gap-5 lg:grid-cols-2">
        @csrf
        @method('put')

        <x-card title="Informasi usaha" subtitle="Dipakai pada halaman Tentang aplikasi pelanggan.">
            <div class="grid gap-4">
                <x-field name="business_name" label="Nama usaha" required>
                    <input id="business_name" name="business_name" type="text" maxlength="80"
                           value="{{ old('business_name', $settings['business_name']) }}"
                           class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                </x-field>

                <x-field name="contact_phone" label="Telepon / WhatsApp CS" hint="Contoh: 0812-3456-7890">
                    <input id="contact_phone" name="contact_phone" type="text" maxlength="30"
                           value="{{ old('contact_phone', $settings['contact_phone']) }}"
                           class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                </x-field>

                <x-field name="contact_email" label="Email CS" hint="Kosongkan bila belum ada.">
                    <input id="contact_email" name="contact_email" type="email" maxlength="120"
                           value="{{ old('contact_email', $settings['contact_email']) }}"
                           class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                </x-field>
            </div>
        </x-card>

        <x-card title="Kebijakan" subtitle="Teks ini dikirim ke aplikasi pelanggan lewat GET /api/v1/app-settings.">
            <div class="grid gap-4">
                <x-field name="cancellation_policy" label="Kebijakan pembatalan">
                    <textarea id="cancellation_policy" name="cancellation_policy" rows="4" maxlength="1000"
                              class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">{{ old('cancellation_policy', $settings['cancellation_policy']) }}</textarea>
                </x-field>

                <x-field name="checkin_policy" label="Kebijakan check-in">
                    <textarea id="checkin_policy" name="checkin_policy" rows="4" maxlength="1000"
                              class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">{{ old('checkin_policy', $settings['checkin_policy']) }}</textarea>
                </x-field>
            </div>
        </x-card>

        <div class="lg:col-span-2">
            <x-app-button type="submit">
                <x-icon name="check" class="size-4" />
                Simpan pengaturan
            </x-app-button>
        </div>
    </form>

    <x-card class="mt-5" title="Belum termasuk" subtitle="Masih menunggu keputusan bisnis, jadi belum diaktifkan.">
        <ul class="list-disc space-y-1 pl-5 text-sm text-text-secondary">
            <li>Pajak dan service charge (mengubah total transaksi dan struk).</li>
            <li>Deposit / uang muka dan kebijakan pembatalan berbayar.</li>
            <li>Buffer time antar sesi dan penalti no-show.</li>
        </ul>
    </x-card>
@endsection
