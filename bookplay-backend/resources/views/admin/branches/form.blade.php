@extends('layouts.admin')
@section('title', $branch->exists ? 'Edit cabang' : 'Tambah cabang')
@section('breadcrumb_eyebrow', 'Cabang · Form')

@section('content')
@php
    $inputClass = 'w-full rounded-md border bg-surface px-3 py-2.5 text-sm text-text-primary placeholder:text-text-tertiary focus:outline-none focus:ring-2 focus:ring-primary/15';
@endphp

<x-page-header
    :title="$branch->exists ? 'Edit cabang' : 'Tambah cabang'"
    :subtitle="$branch->exists ? 'Perbarui identitas cabang yang tampil di aplikasi dan struk.' : 'Cabang baru langsung bisa dipilih pelanggan setelah disimpan.'"
    :breadcrumb="['Cabang' => route('admin.branches.index'), $branch->exists ? $branch->name : 'Baru' => null]"
    :back="route('admin.branches.index')"
>
    <x-slot:actions>
        @if ($branch->exists)
            <x-badge :variant="$branch->is_active ? 'success' : 'neutral'">{{ $branch->statusLabel() }}</x-badge>
        @endif
    </x-slot:actions>
</x-page-header>

<form method="post" action="{{ $branch->exists ? route('admin.branches.update', $branch) : route('admin.branches.store') }}" class="pb-24">
    @csrf
    @if ($branch->exists) @method('PUT') @endif

    <div class="max-w-3xl space-y-5">
        <x-card title="Identitas cabang" subtitle="Nama cabang tampil di header aplikasi, tiket, dan invoice email.">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field name="name" label="Nama cabang" required hint="Contoh: PlayBook Gedangan.">
                    <input id="name" name="name" value="{{ old('name', $branch->name) }}" required
                           class="{{ $inputClass }} {{ $errors->has('name') ? 'border-error' : 'border-border-strong focus:border-primary' }}">
                </x-field>

                <x-field name="code" label="Kode cabang" required hint="Dipakai internal, contoh PSB-GDG.">
                    <input id="code" name="code" value="{{ old('code', $branch->code) }}" required
                           class="{{ $inputClass }} font-mono {{ $errors->has('code') ? 'border-error' : 'border-border-strong focus:border-primary' }}">
                </x-field>

                <x-field name="city" label="Kota" hint="Contoh: Sidoarjo.">
                    <input id="city" name="city" value="{{ old('city', $branch->city) }}"
                           class="{{ $inputClass }} {{ $errors->has('city') ? 'border-error' : 'border-border-strong focus:border-primary' }}">
                </x-field>

                <x-field name="phone" label="Telepon" hint="Nomor yang bisa dihubungi pelanggan.">
                    <input id="phone" name="phone" value="{{ old('phone', $branch->phone) }}" inputmode="tel"
                           class="{{ $inputClass }} {{ $errors->has('phone') ? 'border-error' : 'border-border-strong focus:border-primary' }}">
                </x-field>

                <div class="sm:col-span-2">
                    <x-field name="email" label="Email notifikasi cabang" hint="Email admin cabang untuk OTP, reset kata sandi, dan pemberitahuan booking. Contoh: galihbudi202@gmail.com.">
                        <input id="email" name="email" type="email" value="{{ old('email', $branch->email) }}"
                               class="{{ $inputClass }} {{ $errors->has('email') ? 'border-error' : 'border-border-strong focus:border-primary' }}">
                    </x-field>
                </div>

                <div class="sm:col-span-2">
                    <x-field name="address" label="Alamat" hint="Alamat lengkap untuk halaman detail cabang.">
                        <input id="address" name="address" value="{{ old('address', $branch->address) }}"
                               class="{{ $inputClass }} {{ $errors->has('address') ? 'border-error' : 'border-border-strong focus:border-primary' }}">
                    </x-field>
                </div>
            </div>

            <div class="mt-4 rounded-lg border border-border-subtle bg-surface-sunken/60 p-3">
                <label class="flex items-start gap-2.5 text-sm">
                    <input name="is_active" type="checkbox" value="1" @checked(old('is_active', $branch->is_active ?? true))
                           class="mt-0.5 size-4 rounded border-border-strong text-primary focus:ring-primary/30">
                    <span>
                        <span class="block font-medium text-text-primary">Cabang aktif</span>
                        <span class="mt-0.5 block text-xs text-text-muted">Cabang nonaktif tidak muncul di aplikasi pelanggan.</span>
                    </span>
                </label>
            </div>
        </x-card>

        <div class="flex items-center justify-end gap-2">
            <x-app-button href="{{ route('admin.branches.index') }}" variant="secondary">Batal</x-app-button>
            <x-app-button type="submit">
                <x-icon name="save" class="size-4" />
                Simpan
            </x-app-button>
        </div>
    </div>
</form>
@endsection
