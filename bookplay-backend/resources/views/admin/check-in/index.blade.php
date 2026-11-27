@extends('layouts.admin')
@section('title', 'Check-in')
@section('content')
<style>
    /* ---------------- QR scanner ---------------- */
    .scanner-shell {
        position: relative;
        width: 100%;
        min-height: 280px;
        overflow: hidden;
        border-radius: 0.75rem;
        background: #0b1220;
        isolation: isolate;
    }

    .scanner-shell[data-camera="on"] {
        min-height: 0;
    }

    #qr-reader {
        position: relative;
        z-index: 0;
        width: 100%;
    }

    #qr-reader video {
        display: block !important;
        width: 100% !important;
        height: auto !important;
        margin: 0 !important;
        object-fit: cover;
    }

    /* Kustom overlay kita yang menangani shading, jadi shading bawaan dimatikan. */
    #qr-shaded-region {
        border-color: transparent !important;
    }

    /* Sembunyikan border shader putih bawaan library (kita pakai corner bracket hijau sendiri). */
    #qr-shaded-region > div {
        display: none !important;
    }

    /* Element "Paused" bawaan library tidak perlu tampil (kita punya overlay sendiri). */
    #qr-reader > div:not([id]) {
        display: none !important;
    }

    .scanner-placeholder {
        position: absolute;
        inset: 0;
        z-index: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.35rem;
        padding: 1rem;
        text-align: center;
        color: #cbd5e1;
        background: radial-gradient(circle at 50% 45%, rgba(30, 41, 59, 0.9), #0b1220 70%);
    }

    /* Panel hasil check-in berhasil (kamera sudah dilepas) */
    .scanner-complete {
        position: absolute;
        inset: 0;
        z-index: 4;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.3rem;
        padding: 1.25rem;
        text-align: center;
        color: #ecfdf5;
        background: radial-gradient(circle at 50% 40%, rgba(6, 78, 59, 0.65), #06131f 72%);
        animation: scan-fade-in 0.25s ease-out 1;
    }

    .scanner-complete[hidden] {
        display: none;
    }

    .scanner-complete__icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 56px;
        height: 56px;
        margin-bottom: 0.4rem;
        border-radius: 999px;
        background: rgba(34, 197, 94, 0.16);
        color: #4ade80;
        box-shadow: 0 0 0 1px rgba(74, 222, 128, 0.35), 0 0 26px rgba(74, 222, 128, 0.25);
    }

    .scanner-complete__title {
        font-size: 1rem;
        font-weight: 700;
        color: #bbf7d0;
    }

    .scanner-complete__detail {
        font-size: 0.8125rem;
        line-height: 1.15rem;
        color: rgba(226, 232, 240, 0.85);
        overflow-wrap: anywhere;
    }

    .scanner-complete__action {
        margin-top: 0.85rem;
        border-radius: 0.6rem;
        background: #22c55e;
        padding: 0.55rem 1.5rem;
        font-size: 0.875rem;
        font-weight: 700;
        color: #052e16;
        transition: background-color 0.15s ease;
    }

    .scanner-complete__action:hover {
        background: #4ade80;
    }

    .scanner-complete__action:focus-visible {
        outline: 2px solid #bbf7d0;
        outline-offset: 2px;
    }

    .scanner-overlay {
        position: absolute;
        inset: 0;
        z-index: 2;
        display: none;
        pointer-events: none;
    }

    .scanner-shell[data-state="scanning"] .scanner-overlay,
    .scanner-shell[data-state="detected"] .scanner-overlay,
    .scanner-shell[data-state="success"] .scanner-overlay,
    .scanner-shell[data-state="error"] .scanner-overlay {
        display: block;
    }

    .scanner-shell[data-camera="on"] .scanner-placeholder {
        display: none;
    }

    .scanner-shell[data-camera="off"] .scanner-overlay {
        display: none;
    }

    .scanner-shell[data-complete="true"] .scanner-placeholder {
        display: none;
    }

    .scan-frame {
        --scan-color: #22c55e;
        --scan-glow: rgba(34, 197, 94, 0.55);
        position: absolute;
        top: 50%;
        left: 50%;
        width: var(--scan-frame-size, 200px);
        height: var(--scan-frame-size, 200px);
        transform: translate(-50%, -50%);
        border-radius: 20px;
        /* Overlay gelap transparan di luar frame */
        box-shadow: 0 0 0 9999px rgba(2, 6, 23, 0.55);
        transition: box-shadow 0.25s ease;
    }

    .scanner-shell[data-state="detected"] .scan-frame {
        --scan-color: #facc15;
        --scan-glow: rgba(250, 204, 21, 0.5);
    }

    .scanner-shell[data-state="success"] .scan-frame {
        --scan-color: #4ade80;
        --scan-glow: rgba(74, 222, 128, 0.75);
        box-shadow: 0 0 0 9999px rgba(2, 6, 23, 0.6);
    }

    .scanner-shell[data-state="error"] .scan-frame {
        --scan-color: #ef4444;
        --scan-glow: rgba(239, 68, 68, 0.6);
        animation: scan-shake 0.4s ease-in-out 1;
    }

    .scan-corner {
        position: absolute;
        width: 34px;
        height: 34px;
        border: 4px solid var(--scan-color);
        filter: drop-shadow(0 0 6px var(--scan-glow));
        transition: border-color 0.2s ease;
    }

    .scan-corner--tl {
        top: -2px;
        left: -2px;
        border-right: 0;
        border-bottom: 0;
        border-top-left-radius: 18px;
    }

    .scan-corner--tr {
        top: -2px;
        right: -2px;
        border-left: 0;
        border-bottom: 0;
        border-top-right-radius: 18px;
    }

    .scan-corner--bl {
        bottom: -2px;
        left: -2px;
        border-right: 0;
        border-top: 0;
        border-bottom-left-radius: 18px;
    }

    .scan-corner--br {
        bottom: -2px;
        right: -2px;
        border-left: 0;
        border-top: 0;
        border-bottom-right-radius: 18px;
    }

    .scan-line {
        position: absolute;
        left: 10px;
        right: 10px;
        top: 8px;
        height: 2px;
        border-radius: 999px;
        background: linear-gradient(90deg, transparent, var(--scan-color) 15%, #ecfdf5 50%, var(--scan-color) 85%, transparent);
        box-shadow: 0 0 10px 1px var(--scan-glow), 0 0 22px 4px var(--scan-glow);
        opacity: 0;
    }

    .scanner-shell[data-state="scanning"] .scan-line {
        opacity: 1;
        animation: scan-sweep 2.1s cubic-bezier(0.45, 0, 0.55, 1) infinite alternate;
    }

    .scanner-shell[data-state="detected"] .scan-line {
        opacity: 0.45;
        animation: scan-sweep 2.1s cubic-bezier(0.45, 0, 0.55, 1) infinite alternate;
        animation-play-state: paused;
    }

    .scan-glyph {
        position: absolute;
        top: 50%;
        left: 50%;
        width: 76px;
        height: 76px;
        transform: translate(-50%, -50%);
        display: none;
        align-items: center;
        justify-content: center;
        border-radius: 999px;
        background: rgba(2, 6, 23, 0.42);
        color: var(--scan-color);
        filter: drop-shadow(0 0 12px var(--scan-glow));
    }

    .scanner-shell[data-state="success"] .scan-glyph--success,
    .scanner-shell[data-state="error"] .scan-glyph--error {
        display: flex;
        animation: scan-pop 0.3s ease-out 1;
    }

    .scanner-shell[data-state="success"] .scan-line,
    .scanner-shell[data-state="error"] .scan-line {
        opacity: 0;
        animation: none;
    }

    .scanner-banner {
        position: absolute;
        left: 0.5rem;
        right: 0.5rem;
        bottom: 0.5rem;
        z-index: 3;
        display: flex;
        align-items: center;
        gap: 0.6rem;
        padding: 0.55rem 0.7rem;
        border-radius: 0.65rem;
        border: 1px solid rgba(148, 163, 184, 0.35);
        background: rgba(2, 6, 23, 0.82);
        color: #e2e8f0;
        backdrop-filter: blur(6px);
    }

    .scanner-banner[hidden] {
        display: none;
    }

    .scanner-banner__dot {
        flex: none;
        width: 8px;
        height: 8px;
        border-radius: 999px;
        background: #22c55e;
        box-shadow: 0 0 8px rgba(34, 197, 94, 0.8);
    }

    .scanner-banner[data-state="detected"] .scanner-banner__dot {
        background: #facc15;
        box-shadow: 0 0 8px rgba(250, 204, 21, 0.8);
    }

    .scanner-banner[data-state="success"] {
        border-color: rgba(74, 222, 128, 0.55);
        background: rgba(6, 32, 18, 0.9);
    }

    .scanner-banner[data-state="success"] .scanner-banner__dot {
        background: #4ade80;
        box-shadow: 0 0 8px rgba(74, 222, 128, 0.9);
    }

    .scanner-banner[data-state="error"] {
        border-color: rgba(248, 113, 113, 0.55);
        background: rgba(41, 8, 8, 0.9);
    }

    .scanner-banner[data-state="error"] .scanner-banner__dot {
        background: #ef4444;
        box-shadow: 0 0 8px rgba(239, 68, 68, 0.9);
    }

    .scanner-banner__body {
        flex: 1 1 auto;
        min-width: 0;
    }

    .scanner-banner__title {
        font-size: 0.8125rem;
        font-weight: 600;
        line-height: 1.25rem;
    }

    .scanner-banner[data-state="success"] .scanner-banner__title {
        color: #bbf7d0;
    }

    .scanner-banner[data-state="error"] .scanner-banner__title {
        color: #fecaca;
    }

    .scanner-banner__sub {
        font-size: 0.75rem;
        line-height: 1.1rem;
        color: rgba(226, 232, 240, 0.8);
        overflow-wrap: anywhere;
    }

    .scanner-banner__sub[hidden] {
        display: none;
    }

    .scanner-banner__action {
        flex: none;
        border-radius: 0.5rem;
        border: 1px solid rgba(226, 232, 240, 0.45);
        padding: 0.3rem 0.6rem;
        font-size: 0.75rem;
        font-weight: 600;
        color: #f8fafc;
        transition: background-color 0.15s ease;
    }

    .scanner-banner__action:hover {
        background: rgba(226, 232, 240, 0.16);
    }

    .scanner-banner__action[hidden] {
        display: none;
    }

    .scanner-status {
        display: inline-flex;
        align-items: center;
        gap: 0.375rem;
        border-radius: 999px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        padding: 0.25rem 0.55rem;
        font-size: 0.75rem;
        font-weight: 600;
        color: #475569;
        white-space: nowrap;
    }

    .scanner-status__dot {
        width: 6px;
        height: 6px;
        border-radius: 999px;
        background: #94a3b8;
    }

    .scanner-status[data-state="scanning"] {
        border-color: rgba(34, 197, 94, 0.4);
        background: rgba(34, 197, 94, 0.1);
        color: #15803d;
    }

    .scanner-status[data-state="scanning"] .scanner-status__dot {
        background: #22c55e;
        animation: scan-pulse 1.4s ease-in-out infinite;
    }

    .scanner-status[data-state="detected"] {
        border-color: rgba(217, 119, 6, 0.4);
        background: rgba(250, 204, 21, 0.14);
        color: #b45309;
    }

    .scanner-status[data-state="detected"] .scanner-status__dot {
        background: #eab308;
        animation: scan-pulse 0.9s ease-in-out infinite;
    }

    .scanner-status[data-state="success"] {
        border-color: rgba(34, 197, 94, 0.45);
        background: rgba(34, 197, 94, 0.12);
        color: #15803d;
    }

    .scanner-status[data-state="success"] .scanner-status__dot {
        background: #16a34a;
    }

    .scanner-status[data-state="error"] {
        border-color: rgba(220, 38, 38, 0.4);
        background: rgba(220, 38, 38, 0.1);
        color: #b91c1c;
    }

    .scanner-status[data-state="error"] .scanner-status__dot {
        background: #ef4444;
    }

    .scanner-flash {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        border-radius: 0.5rem;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        padding: 0.5rem 0.6rem;
        font-size: 0.75rem;
        font-weight: 600;
        color: #334155;
        transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease, opacity 0.15s ease;
    }

    .scanner-flash[hidden] {
        display: none;
    }

    .scanner-flash[data-active="true"] {
        border-color: rgba(234, 179, 8, 0.6);
        background: #fef9c3;
        color: #a16207;
    }

    .scanner-flash:disabled {
        cursor: not-allowed;
        opacity: 0.5;
    }

    .scanner-shell[data-state="detected"] .scan-frame::after,
    .scanner-shell[data-state="success"] .scan-frame::after {
        content: "";
        position: absolute;
        inset: 0;
        border-radius: 20px;
        background: var(--scan-color);
        opacity: 0.08;
    }

    @keyframes scan-sweep {
        from { top: 8px; }
        to { top: calc(100% - 10px); }
    }

    @keyframes scan-pulse {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.45; transform: scale(0.82); }
    }

    @keyframes scan-pop {
        from { opacity: 0; transform: translate(-50%, -50%) scale(0.82); }
        to { opacity: 1; transform: translate(-50%, -50%) scale(1); }
    }

    @keyframes scan-shake {
        0%, 100% { transform: translate(-50%, -50%); }
        25% { transform: translate(calc(-50% - 6px), -50%); }
        75% { transform: translate(calc(-50% + 6px), -50%); }
    }

    @keyframes scan-fade-in {
        from { opacity: 0; transform: translateY(6px); }
        to { opacity: 1; transform: translateY(0); }
    }

    @media (prefers-reduced-motion: reduce) {
        .scan-line,
        .scanner-status__dot,
        .scan-glyph {
            animation: none !important;
        }
    }
</style>

<div class="mb-6">
    <p class="text-sm text-text-muted">Scan QR tiket yang sudah dibayar</p>
    <h2 class="text-2xl font-bold sm:text-3xl">Check-in</h2>
</div>

<div class="grid gap-6 lg:grid-cols-2">
    <div class="rounded-xl border border-border bg-surface p-5 shadow-sm">
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h3 class="font-semibold">Scanner QR</h3>
                <p class="text-xs text-text-muted">Arahkan kamera ke QR pada tiket customer.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="start-scanner" class="rounded-lg bg-primary px-3 py-2 text-sm font-medium text-primary-foreground">Mulai kamera</button>
                <button type="button" id="stop-scanner" class="rounded-lg border border-border bg-surface px-3 py-2 text-sm font-medium">Stop</button>
                <button type="button" id="flash-toggle" class="scanner-flash" hidden aria-pressed="false" title="Flash tidak tersedia">
                    <x-icon name="flashlight" class="size-3.5" />
                    <span id="flash-toggle-label">Flash</span>
                </button>
                <span id="scanner-status" class="scanner-status" data-state="idle" role="status" aria-live="polite">
                    <span class="scanner-status__dot"></span>
                    <span id="scanner-status-text">Siap scan</span>
                </span>
            </div>
        </div>

        <div id="scanner-shell" class="scanner-shell" data-state="idle" data-camera="off" data-complete="false">
            <div id="qr-reader"></div>

            <div id="scanner-overlay" class="scanner-overlay" aria-hidden="true">
                <div id="scan-frame" class="scan-frame">
                    <span class="scan-corner scan-corner--tl"></span>
                    <span class="scan-corner scan-corner--tr"></span>
                    <span class="scan-corner scan-corner--bl"></span>
                    <span class="scan-corner scan-corner--br"></span>
                    <span class="scan-line"></span>
                    <span class="scan-glyph scan-glyph--success"><x-icon name="check" class="size-12" /></span>
                    <span class="scan-glyph scan-glyph--error"><x-icon name="x" class="size-12" /></span>
                </div>
            </div>

            <div id="scanner-placeholder" class="scanner-placeholder">
                <x-icon name="qr-code" class="size-10" />
                <p class="text-sm font-medium">Kamera belum aktif</p>
                <p class="text-xs opacity-70">Tekan "Mulai kamera" untuk memindai QR tiket.</p>
            </div>

            <div id="scanner-complete" class="scanner-complete" role="status" aria-live="polite" hidden>
                <span class="scanner-complete__icon"><x-icon name="check" class="size-7" /></span>
                <p class="scanner-complete__title">Check-in Berhasil!</p>
                <p id="scanner-complete-detail" class="scanner-complete__detail"></p>
                <button type="button" id="scanner-complete-done" class="scanner-complete__action">Selesai</button>
            </div>

            <div id="scanner-banner" class="scanner-banner" data-state="scanning" role="status" aria-live="polite" hidden>
                <span class="scanner-banner__dot"></span>
                <div class="scanner-banner__body">
                    <p id="scanner-banner-title" class="scanner-banner__title">Arahkan QR Code ke dalam kotak</p>
                    <p id="scanner-banner-sub" class="scanner-banner__sub" hidden></p>
                </div>
                <button type="button" id="scanner-banner-action" class="scanner-banner__action" hidden>Coba lagi</button>
            </div>
        </div>

        <p id="scanner-hint" class="mt-2 text-xs text-text-muted">
            Aktifkan flash pada tombol <span class="font-medium">Flash</span> bila ruangan gelap. Jika kamera tidak tersedia, gunakan input manual di bawah.
        </p>
    </div>

    <div class="rounded-xl border border-border bg-surface p-5 shadow-sm">
        <h3 class="font-semibold">Input manual</h3>
        <p class="mb-4 text-xs text-text-muted">Masukkan kode booking, misalnya BK-ABC123.</p>
        <form id="manual-form" class="flex flex-col gap-2 sm:flex-row">
            <input id="manual-code" name="code" type="text" placeholder="BK-ABC123" class="w-full rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">Cari</button>
        </form>

        <div id="message" class="mt-4 hidden rounded-lg border p-3 text-sm"></div>

        <div id="booking-result" class="mt-5 hidden rounded-xl border border-border bg-background p-4">
            <div class="mb-3 flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs uppercase tracking-wide text-text-muted">Booking</p>
                    <p id="booking-code" class="text-lg font-bold"></p>
                </div>
                <span id="booking-status" class="rounded-full bg-surface px-2 py-1 text-xs font-medium text-text-secondary"></span>
            </div>
            <dl class="grid grid-cols-2 gap-3 text-sm">
                <div>
                    <dt class="text-text-muted">Pelanggan</dt>
                    <dd id="booking-customer" class="font-medium"></dd>
                </div>
                <div>
                    <dt class="text-text-muted">Ruangan</dt>
                    <dd id="booking-room" class="font-medium"></dd>
                </div>
                <div>
                    <dt class="text-text-muted">Tanggal</dt>
                    <dd id="booking-date" class="font-medium"></dd>
                </div>
                <div>
                    <dt class="text-text-muted">Jam</dt>
                    <dd id="booking-time" class="font-medium"></dd>
                </div>
                <div>
                    <dt class="text-text-muted">Durasi</dt>
                    <dd id="booking-duration" class="font-medium"></dd>
                </div>
                <div>
                    <dt class="text-text-muted">Pembayaran</dt>
                    <dd id="booking-payment" class="font-medium"></dd>
                </div>
            </dl>
            <p id="booking-checked-in" class="mt-3 text-xs text-text-muted"></p>
            <button type="button" id="check-in-button" class="mt-4 w-full rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">Check-in</button>
        </div>
    </div>
</div>

<section id="running-bookings-section" class="mt-6 rounded-xl border border-border bg-surface p-5 shadow-sm">
    <div class="mb-4 flex items-center justify-between">
        <div>
            <h3 class="font-semibold">Ruangan sedang berjalan</h3>
            <p class="text-xs text-text-muted">Booking yang sudah check-in dan belum check-out.</p>
        </div>
        <span id="running-bookings-count" class="rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold text-primary">{{ $runningBookings->count() }} aktif</span>
    </div>
    <p id="running-bookings-empty" class="text-sm text-text-muted {{ $runningBookings->isEmpty() ? '' : 'hidden' }}">Belum ada ruangan yang sedang berjalan.</p>
    <div id="running-bookings-table-wrap" class="overflow-x-auto {{ $runningBookings->isEmpty() ? 'hidden' : '' }}">
        <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase text-text-muted">
                        <th class="pb-2">Ruangan</th>
                        <th class="pb-2">Kode booking</th>
                        <th class="pb-2">Pelanggan</th>
                        <th class="pb-2">Tanggal</th>
                        <th class="pb-2">Mulai</th>
                        <th class="pb-2">Selesai</th>
                        <th class="pb-2">Check-in</th>
                        <th class="pb-2">Aksi</th>
                    </tr>
                </thead>
                <tbody id="running-bookings-tbody">
                    @foreach ($runningBookings as $rb)
                        <tr class="border-t border-border" id="running-{{ $rb->booking_code }}">
                            <td class="py-2 font-medium">{{ $rb->room?->name ?? '-' }}</td>
                            <td class="py-2">{{ $rb->booking_code }}</td>
                            <td class="py-2">{{ $rb->user?->name ?? '-' }}</td>
                            <td class="py-2">{{ $rb->booking_date?->format('d M Y') }}</td>
                            <td class="py-2">{{ substr((string) $rb->start_time, 0, 5) }}</td>
                            <td class="py-2">{{ substr((string) $rb->end_time, 0, 5) }}</td>
                            <td class="py-2">{{ optional($rb->ticket?->checked_in_at)->format('H:i') }}</td>
                            <td class="py-2">
                                <form method="post" action="{{ route('admin.tickets.check-out', $rb->ticket?->id ?? 0) }}" onsubmit="return confirm('Check-out ruangan {{ $rb->room?->name }}?')" class="inline" style="display:inline">
                                    @csrf
                                    <button type="submit" class="rounded bg-error px-3 py-1.5 text-xs font-medium text-error-foreground hover:bg-error/90" {{ $rb->ticket?->id === null ? 'disabled' : '' }}>Check-out</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
    </div>
</section>

<script src="{{ asset('vendor/html5-qrcode/html5-qrcode.min.js') }}"></script>
<script>
    (function () {
        'use strict';

        const lookupUrl = @json(route('admin.check-in.lookup'));
        const checkInUrl = (id) => @json(url('/admin/bookings')) + '/' + id + '/check-in';
        const checkOutUrlBase = @json(url('/admin/tickets'));
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

        const SCAN_STATE = {
            IDLE: 'idle',
            SCANNING: 'scanning',
            DETECTED: 'detected',
            SUCCESS: 'success',
            ERROR: 'error',
        };

        const STATUS_LABEL = {
            idle: 'Siap scan',
            scanning: 'Memindai',
            detected: 'Memvalidasi',
            success: 'Berhasil',
            error: 'Gagal',
        };

        const DEFAULT_HINT = 'Tekan Mulai kamera, lalu arahkan QR Code tiket ke dalam kotak. Jika kamera tidak tersedia, gunakan input manual di bawah.';
        const TORCH_HINT = 'Aktifkan tombol Flash bila ruangan gelap.';
        const NO_TORCH_HINT = 'Kamera ini tidak mendukung flash (torch). Pastikan pencahayaan cukup saat memindai.';

        // Nilai enum Html5QrcodeScannerState (fallback bila global belum siap).
        const H5Q_SCANNING = (window.Html5QrcodeScannerState && window.Html5QrcodeScannerState.SCANNING) || 2;
        const H5Q_PAUSED = (window.Html5QrcodeScannerState && window.Html5QrcodeScannerState.PAUSED) || 3;

        const RESUME_DELAY_MS = { success: 2400, error: 4200 };
        const DUPLICATE_WINDOW_MS = 6000;

        const els = {
            shell: document.getElementById('scanner-shell'),
            placeholder: document.getElementById('scanner-placeholder'),
            completePanel: document.getElementById('scanner-complete'),
            completeDetail: document.getElementById('scanner-complete-detail'),
            completeDone: document.getElementById('scanner-complete-done'),
            banner: document.getElementById('scanner-banner'),
            bannerTitle: document.getElementById('scanner-banner-title'),
            bannerSub: document.getElementById('scanner-banner-sub'),
            bannerAction: document.getElementById('scanner-banner-action'),
            startBtn: document.getElementById('start-scanner'),
            stopBtn: document.getElementById('stop-scanner'),
            flashBtn: document.getElementById('flash-toggle'),
            flashLabel: document.getElementById('flash-toggle-label'),
            status: document.getElementById('scanner-status'),
            statusText: document.getElementById('scanner-status-text'),
            hint: document.getElementById('scanner-hint'),
            message: document.getElementById('message'),
            result: document.getElementById('booking-result'),
            checkInBtn: document.getElementById('check-in-button'),
            manualForm: document.getElementById('manual-form'),
            manualCode: document.getElementById('manual-code'),
        };

        let scanner = null;
        let isStarting = false;
        let isBusy = false;                // processing lock selama validasi & check-in
        let lastCode = null;
        let lastCodeAt = 0;
        let handledCodes = new Set();      // kode yang sudah sukses check-in di sesi ini
        let resumeTimer = null;
        let torchOn = false;
        let torchSupported = false;
        let pausedByVisibility = false;
        let audioCtx = null;
        let bannerActionHandler = null;
        let currentBooking = null;

        /* ------------------------------ UI helpers ----------------------------- */

        function setBanner(state, title, sub, action) {
            if (!state) {
                els.banner.hidden = true;
                els.bannerAction.hidden = true;
                bannerActionHandler = null;
                return;
            }

            els.banner.dataset.state = state;
            els.bannerTitle.textContent = title || '';

            if (sub) {
                els.bannerSub.textContent = sub;
                els.bannerSub.hidden = false;
            } else {
                els.bannerSub.textContent = '';
                els.bannerSub.hidden = true;
            }

            bannerActionHandler = action && typeof action.handler === 'function' ? action.handler : null;
            els.bannerAction.hidden = !bannerActionHandler;
            if (bannerActionHandler) {
                els.bannerAction.textContent = action.label || 'Coba lagi';
            }

            els.banner.hidden = !title;
        }

        function setScanState(state) {
            els.shell.dataset.state = state;
            els.status.dataset.state = state;
            els.statusText.textContent = STATUS_LABEL[state] || STATUS_LABEL.idle;

            if (state === SCAN_STATE.IDLE) {
                setBanner(null);
            } else if (state === SCAN_STATE.SCANNING) {
                setBanner(SCAN_STATE.SCANNING, 'Arahkan QR Code ke dalam kotak', null, null);
            }
        }

        function setMessage(text, type) {
            type = type || 'error';
            els.message.textContent = text;
            els.message.classList.remove('hidden', 'border-error/30', 'bg-error/5', 'text-error', 'border-success/30', 'bg-success/5', 'text-success', 'border-primary/30', 'bg-primary/5', 'text-primary');
            if (type === 'success') {
                els.message.classList.add('border-success/30', 'bg-success/5', 'text-success');
            } else if (type === 'info') {
                els.message.classList.add('border-primary/30', 'bg-primary/5', 'text-primary');
            } else {
                els.message.classList.add('border-error/30', 'bg-error/5', 'text-error');
            }
        }

        /* ------------------------------ Success panel ------------------------------ */

        // Ditampilkan setelah check-in berhasil; kamera sudah dimatikan di titik ini.
        function showComplete(booking) {
            const detail = [booking && booking.booking_code, booking && booking.customer, booking && booking.room]
                .filter(function (part) { return !!part; })
                .join(' \u2022 ');

            els.completeDetail.textContent = detail;
            els.shell.dataset.complete = 'true';
            els.completePanel.hidden = false;
            setBanner(null);
        }

        function hideComplete() {
            els.shell.dataset.complete = 'false';
            els.completePanel.hidden = true;
        }

        // Tombol "Selesai": reset tampilan lalu langsung siap memindai tiket berikutnya.
        function resetScannerForNext() {
            hideComplete();
            resetManualResult();
            clearResumeTimer();
            lastCode = null;
            lastCodeAt = 0;
            setScanState(SCAN_STATE.IDLE);
            startScanner();
        }

        function updateFlashUi() {
            const supported = !!scanner && torchSupported;
            const active = supported && torchOn;

            els.flashBtn.hidden = !scanner;
            els.flashBtn.disabled = !supported;
            els.flashBtn.dataset.active = active ? 'true' : 'false';
            els.flashBtn.setAttribute('aria-pressed', active ? 'true' : 'false');
            els.flashLabel.textContent = active ? 'Flash aktif' : 'Flash';

            if (!scanner) {
                els.flashBtn.title = 'Flash hanya tersedia saat kamera aktif';
            } else if (!supported) {
                els.flashBtn.title = 'Flash tidak didukung kamera ini';
            } else {
                els.flashBtn.title = active ? 'Matikan flash' : 'Nyalakan flash';
            }

            els.hint.textContent = !scanner ? DEFAULT_HINT : (supported ? TORCH_HINT : NO_TORCH_HINT);
        }

        /* --------------------------- Feedback (audio) -------------------------- */

        function audioContext() {
            if (audioCtx) return audioCtx;
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return null;
            try {
                audioCtx = new Ctx();
            } catch (error) {
                audioCtx = null;
            }
            return audioCtx;
        }

        function playTone(kind) {
            const ctx = audioContext();
            if (!ctx) return;
            if (ctx.state === 'suspended') {
                ctx.resume().catch(function () {});
            }

            const start = ctx.currentTime + 0.01;
            const notes = kind === 'success'
                ? [[880, 0, 0.12], [1320, 0.11, 0.16]]
                : [[320, 0, 0.16], [220, 0.17, 0.2]];

            notes.forEach(function (note) {
                const freq = note[0];
                const delay = note[1];
                const duration = note[2];
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();

                osc.type = kind === 'success' ? 'sine' : 'square';
                osc.frequency.setValueAtTime(freq, start + delay);
                gain.gain.setValueAtTime(0.0001, start + delay);
                gain.gain.exponentialRampToValueAtTime(0.14, start + delay + 0.015);
                gain.gain.exponentialRampToValueAtTime(0.0001, start + delay + duration);

                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(start + delay);
                osc.stop(start + delay + duration + 0.03);
            });
        }

        function vibrate(kind) {
            if (typeof navigator.vibrate !== 'function') return;
            try {
                navigator.vibrate(kind === 'success' ? [50] : [90, 60, 90]);
            } catch (error) {
                /* tidak didukung */
            }
        }

        function feedback(kind) {
            playTone(kind);
            vibrate(kind);
        }

        /* ------------------------------- HTTP -------------------------------- */

        function statusMessage(status) {
            if (status === 419) return 'Sesi halaman kedaluwarsa. Muat ulang halaman lalu coba lagi.';
            if (status === 401 || status === 403) return 'Anda tidak memiliki akses untuk aksi ini.';
            if (status === 429) return 'Terlalu banyak percobaan. Tunggu sebentar.';
            if (status >= 500) return 'Server sedang bermasalah. Coba lagi.';
            return 'Permintaan gagal. Coba lagi.';
        }

        async function postJson(url, payload) {
            const options = {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
            };
            if (payload) options.body = JSON.stringify(payload);

            const response = await fetch(url, options);
            let data = {};
            try {
                data = await response.json();
            } catch (error) {
                data = {};
            }

            return {
                ok: response.ok && data.success !== false,
                status: response.status,
                data: data,
                message: data.message || (response.ok ? '' : statusMessage(response.status)),
            };
        }

        /* ------------------------------ Camera -------------------------------- */

        function frameSizeFrom(width, height) {
            const smallest = Math.min(width || 320, height || 320);
            return Math.round(Math.min(Math.max(smallest * 0.62, 150), 300));
        }

        function syncFrameSize() {
            const rect = els.shell.getBoundingClientRect();
            els.shell.style.setProperty('--scan-frame-size', frameSizeFrom(rect.width, rect.height) + 'px');
        }

        function scanConfig() {
            return {
                fps: 12,
                qrbox: function (viewWidth, viewHeight) {
                    const size = frameSizeFrom(viewWidth, viewHeight);
                    return { width: size, height: size };
                },
                aspectRatio: 4 / 3,
                disableFlip: false,
                videoConstraints: {
                    facingMode: { ideal: 'environment' },
                    width: { ideal: 1280 },
                    height: { ideal: 960 },
                },
            };
        }

        function fallbackConfig() {
            return {
                fps: 10,
                qrbox: function (viewWidth, viewHeight) {
                    const size = frameSizeFrom(viewWidth, viewHeight);
                    return { width: size, height: size };
                },
            };
        }

        function shouldRetryWithDefaults(error) {
            const name = String((error && error.name) || '');
            const text = (name + ' ' + (typeof error === 'string' ? error : (error && error.message) || '')).toLowerCase();
            return text.indexOf('overconstrained') !== -1
                || text.indexOf('notsupported') !== -1
                || text.indexOf('not supported') !== -1
                || text.indexOf('constraint') !== -1
                || text.indexOf('typeerror') !== -1;
        }

        function cameraErrorMessage(error) {
            const name = String((error && error.name) || '');
            const text = (name + ' ' + (typeof error === 'string' ? error : (error && error.message) || '')).toLowerCase();

            if (text.indexOf('notallowed') !== -1 || text.indexOf('permission') !== -1 || text.indexOf('denied') !== -1) {
                return 'Izin kamera ditolak. Aktifkan izin kamera untuk situs ini di browser, lalu tekan "Mulai kamera" lagi.';
            }
            if (text.indexOf('notfound') !== -1 || text.indexOf('devicesnotfound') !== -1 || text.indexOf('no camera') !== -1) {
                return 'Kamera tidak ditemukan pada perangkat ini.';
            }
            if (text.indexOf('notreadable') !== -1 || text.indexOf('trackstarterror') !== -1 || text.indexOf('in use') !== -1) {
                return 'Kamera sedang digunakan aplikasi lain. Tutup aplikasi tersebut lalu coba lagi.';
            }
            if (text.indexOf('overconstrained') !== -1) {
                return 'Kamera tidak mendukung pengaturan yang diminta.';
            }
            return 'Kamera tidak dapat diakses. Gunakan input manual di bawah atau coba lagi.';
        }

        function showCameraError(message) {
            setScanState(SCAN_STATE.ERROR);
            els.shell.dataset.camera = 'off';
            setBanner(SCAN_STATE.ERROR, message, null, {
                label: 'Coba lagi',
                handler: function () {
                    startScanner();
                },
            });
            setMessage(message, 'error');
        }

        async function tuneCamera() {
            if (!scanner) return;

            let caps = null;
            try {
                caps = scanner.getRunningTrackCapabilities();
            } catch (error) {
                caps = null;
            }

            const focusModes = caps && Array.isArray(caps.focusMode) ? caps.focusMode : [];
            const focusMode = focusModes.indexOf('continuous') !== -1
                ? 'continuous'
                : (focusModes.indexOf('single-shot') !== -1 ? 'single-shot' : null);

            if (focusMode) {
                try {
                    await scanner.applyVideoConstraints({ advanced: [{ focusMode: focusMode }] });
                } catch (error) {
                    /* autofocus tidak wajib */
                }
            }

            torchSupported = !!(caps && caps.torch === true);
            if (!torchSupported) {
                try {
                    const refreshed = scanner.getRunningTrackCapabilities();
                    torchSupported = !!(refreshed && refreshed.torch === true);
                } catch (error) {
                    torchSupported = false;
                }
            }

            torchOn = false;
            updateFlashUi();
        }

        async function startCamera(instance) {
            try {
                await instance.start({ facingMode: 'environment' }, scanConfig(), onDecoded, function () {});
                return;
            } catch (error) {
                if (!shouldRetryWithDefaults(error)) throw error;
            }

            try {
                instance.clear();
            } catch (error) {
                /* abaikan */
            }

            await instance.start({ facingMode: 'environment' }, fallbackConfig(), onDecoded, function () {});
        }

        async function startScanner() {
            if (scanner || isStarting) return;

            if (!window.Html5Qrcode) {
                showCameraError('Library pemindai QR gagal dimuat. Muat ulang halaman lalu coba lagi.');
                return;
            }

            isStarting = true;
            clearResumeTimer();
            hideComplete();
            audioContext(); // buka audio setelah interaksi user

            els.startBtn.disabled = true;
            els.stopBtn.disabled = true;
            els.status.dataset.state = SCAN_STATE.IDLE;
            els.statusText.textContent = 'Memulai kamera...';

            const config = window.Html5QrcodeSupportedFormats
                ? { formatsToSupport: [window.Html5QrcodeSupportedFormats.QR_CODE] }
                : undefined;

            let instance;
            try {
                instance = new window.Html5Qrcode('qr-reader', config);
                await startCamera(instance);
            } catch (error) {
                try {
                    if (instance) instance.clear();
                } catch (clearError) {
                    /* abaikan */
                }
                isStarting = false;
                els.startBtn.disabled = false;
                els.stopBtn.disabled = true;
                showCameraError(cameraErrorMessage(error));
                updateFlashUi();
                return;
            }

            scanner = instance;
            isStarting = false;
            els.shell.dataset.camera = 'on';
            els.startBtn.disabled = true;
            els.stopBtn.disabled = false;
            syncFrameSize();
            setScanState(SCAN_STATE.SCANNING);
            setMessage('Kamera aktif. Arahkan QR tiket ke dalam kotak.', 'info');
            await tuneCamera();
        }

        async function stopScanner() {
            clearResumeTimer();

            const instance = scanner;
            scanner = null;
            torchOn = false;
            torchSupported = false;
            pausedByVisibility = false;

            if (instance) {
                try {
                    await instance.stop();
                } catch (error) {
                    /* kamera mungkin belum berjalan */
                }
                try {
                    instance.clear();
                } catch (error) {
                    /* abaikan */
                }
            }

            els.shell.dataset.camera = 'off';
            els.startBtn.disabled = false;
            els.stopBtn.disabled = true;
            updateFlashUi();
            setScanState(SCAN_STATE.IDLE);
        }

        async function pauseScanning() {
            if (!scanner) return;
            try {
                if (scanner.getState() === H5Q_SCANNING) {
                    await scanner.pause(true);
                }
            } catch (error) {
                /* abaikan */
            }
        }

        async function resumeScanning() {
            clearResumeTimer();

            if (!scanner) {
                setScanState(SCAN_STATE.IDLE);
                return;
            }

            try {
                if (scanner.getState() === H5Q_PAUSED) {
                    await scanner.resume();
                }
            } catch (error) {
                await stopScanner();
                showCameraError('Kamera terhenti. Tekan "Coba lagi" untuk melanjutkan pemindaian.');
                return;
            }

            setScanState(SCAN_STATE.SCANNING);
        }

        function scheduleResume(ms) {
            clearResumeTimer();
            resumeTimer = window.setTimeout(function () {
                resumeTimer = null;
                resumeScanning();
            }, ms);
        }

        function clearResumeTimer() {
            if (resumeTimer) {
                window.clearTimeout(resumeTimer);
                resumeTimer = null;
            }
        }

        async function toggleFlash() {
            if (!scanner) return;

            if (!torchSupported) {
                setMessage('Flash tidak didukung kamera ini.', 'info');
                return;
            }

            const nextState = !torchOn;
            els.flashBtn.disabled = true;

            try {
                await scanner.applyVideoConstraints({ advanced: [{ torch: nextState }] });
                torchOn = nextState;
            } catch (error) {
                torchSupported = false;
                torchOn = false;
                setMessage('Flash tidak dapat diaktifkan pada kamera ini.', 'info');
            }

            updateFlashUi();
        }

        /* --------------------------- Scan / check-in --------------------------- */

        function normalizeCode(raw) {
            let code = String(raw || '').trim();
            if (code.toUpperCase().indexOf('BOOKPLAY:') === 0) {
                code = code.slice('BOOKPLAY:'.length).trim();
            }
            return code;
        }

        function checkInBlockedMessage(booking) {
            if (booking.checked_in_at) return 'Booking sudah check-in.';
            if (booking.payment_status && booking.payment_status !== 'paid') return 'Booking belum dibayar.';
            if (booking.status === 'cancelled') return 'Booking dibatalkan.';
            if (booking.status === 'completed') return 'Booking sudah selesai.';
            return 'Booking tidak dapat check-in.';
        }

        function onDecoded(decodedText) {
            handleScan(decodedText).catch(function () {
                isBusy = false;
            });
        }

        async function handleScan(rawText) {
            if (!scanner || isBusy) return;

            const code = normalizeCode(rawText);
            if (!code) return;

            // Jangan proses ulang tiket yang sudah berhasil check-in di sesi ini.
            if (handledCodes.has(code)) return;

            // Cegah request berulang saat QR yang sama masih di depan kamera.
            const now = Date.now();
            if (code === lastCode && now - lastCodeAt < DUPLICATE_WINDOW_MS) return;
            lastCode = code;
            lastCodeAt = now;

            isBusy = true;
            await pauseScanning();
            setScanState(SCAN_STATE.DETECTED);
            setBanner(SCAN_STATE.DETECTED, 'QR Code terdeteksi, memvalidasi tiket...', code, null);

            try {
                const lookup = await postJson(lookupUrl, { code: rawText });

                if (!lookup.ok) {
                    scanFailed(lookup.message || 'Booking tidak ditemukan.', code);
                    return;
                }

                const booking = lookup.data.booking || {};

                if (!booking.can_check_in) {
                    scanFailed(checkInBlockedMessage(booking), code);
                    return;
                }

                const result = await postJson(checkInUrl(booking.id), null);

                if (!result.ok) {
                    scanFailed(result.message || 'Check-in gagal.', code);
                    return;
                }

                await onScanSuccess(result.data.booking || booking);
            } catch (error) {
                scanFailed('Gagal menghubungi server. Periksa koneksi lalu coba lagi.', code);
            } finally {
                isBusy = false;
            }
        }

        async function onScanSuccess(booking) {
            const code = normalizeCode(booking.booking_code || '');
            if (code) handledCodes.add(code);

            // Check-in berhasil: kamera langsung dimatikan (dilepas) dan tampil panel hasil.
            await stopScanner();
            resetManualResult();
            setScanState(SCAN_STATE.SUCCESS);
            showComplete(booking);
            setMessage('Check-in berhasil untuk ' + (booking.booking_code || 'booking') + '.', 'success');
            feedback('success');

            // Langsung tampilkan di daftar ruangan aktif, lalu rekonsiliasi dengan server.
            upsertRunningRow(booking);
            await refreshRunningList();
        }

        function scanFailed(message, code) {
            setScanState(SCAN_STATE.ERROR);
            setBanner(SCAN_STATE.ERROR, message, code ? 'Kode: ' + code : '', {
                label: 'Coba lagi',
                handler: function () {
                    lastCode = null;
                    lastCodeAt = 0;
                    resumeScanning();
                },
            });
            setMessage(message, 'error');
            feedback('error');
            if (window.PlayBookToast) {
                window.PlayBookToast.show(message, 'error');
            }
            scheduleResume(RESUME_DELAY_MS.error);
        }

        /* --------------------------- Booking preview --------------------------- */

        function fill(value) {
            return value === null || value === undefined || value === '' ? '-' : value;
        }

        function renderBooking(data) {
            if (!data || data.success === false) {
                els.result.classList.add('hidden');
                currentBooking = null;
                setMessage((data && data.message) || 'Booking tidak ditemukan.');
                return;
            }

            const booking = data.booking || {};
            const wasCheckedIn = !!booking.checked_in_at;
            currentBooking = booking;

            document.getElementById('booking-code').textContent = fill(booking.booking_code);
            document.getElementById('booking-customer').textContent = fill(booking.customer);
            document.getElementById('booking-room').textContent = fill(booking.room);
            document.getElementById('booking-date').textContent = fill(booking.booking_date);
            document.getElementById('booking-time').textContent = fill(booking.start_time) + ' - ' + fill(booking.end_time);
            document.getElementById('booking-duration').textContent = (booking.duration_hours || 0) + ' jam';
            document.getElementById('booking-payment').textContent = fill(booking.payment_status);
            document.getElementById('booking-status').textContent = fill(booking.status);
            document.getElementById('booking-checked-in').textContent = booking.checked_in_at
                ? 'Check-in: ' + new Date(booking.checked_in_at).toLocaleString('id-ID')
                : 'Belum check-in.';

            if (data.checkInSucceeded) {
                els.checkInBtn.dataset.mode = 'done';
                els.checkInBtn.disabled = false;
                els.checkInBtn.textContent = 'Selesai';
            } else if (booking.can_check_in) {
                els.checkInBtn.dataset.mode = 'checkin';
                els.checkInBtn.disabled = false;
                els.checkInBtn.textContent = 'Check-in';
            } else {
                els.checkInBtn.dataset.mode = '';
                els.checkInBtn.disabled = true;
                els.checkInBtn.textContent = wasCheckedIn ? 'Sudah check-in' : 'Tidak dapat check-in';
            }

            els.result.classList.remove('hidden');

            if (data.checkInSucceeded) {
                setMessage('Check-in berhasil.', 'success');
            } else {
                setMessage(wasCheckedIn ? 'Booking sudah check-in.' : 'Booking ditemukan. Siap check-in.', wasCheckedIn ? 'info' : 'success');
            }
        }

        function clearManualResult() {
            currentBooking = null;
            els.result.classList.add('hidden');
            els.checkInBtn.dataset.mode = '';
            els.checkInBtn.disabled = false;
            els.checkInBtn.textContent = 'Check-in';
            els.message.classList.add('hidden');
            els.message.textContent = '';
        }

        // Reset kartu booking + input manual setelah check-in selesai.
        function resetManualResult() {
            clearManualResult();
            els.manualCode.value = '';
        }

        async function lookupCode(code) {
            setMessage('Mencari booking...', 'info');
            try {
                const lookup = await postJson(lookupUrl, { code: code });
                if (!lookup.ok) {
                    renderBooking({ success: false, message: lookup.message || 'Booking tidak ditemukan.' });
                    return;
                }
                renderBooking({ success: true, booking: lookup.data.booking || {} });
            } catch (error) {
                setMessage('Gagal menghubungi server.');
            }
        }

        async function refreshRunningList() {
            const controller = typeof AbortController === 'function' ? new AbortController() : null;
            const timer = controller
                ? window.setTimeout(function () { controller.abort(); }, 5000)
                : null;

            try {
                const options = {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
                    credentials: 'same-origin',
                    cache: 'no-store',
                };
                if (controller) options.signal = controller.signal;

                const response = await fetch(window.location.href, options);
                if (!response.ok) return false;

                const html = await response.text();
                const parsed = new DOMParser().parseFromString(html, 'text/html');
                const fresh = parsed.getElementById('running-bookings-section');
                const current = document.getElementById('running-bookings-section');

                if (!fresh || !current) return false;
                current.innerHTML = fresh.innerHTML;
                return true;
            } catch (error) {
                return false;
            } finally {
                if (timer) window.clearTimeout(timer);
            }
        }

        const MONTH_LABELS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

        function formatBookingDate(value) {
            if (!value) return '-';
            const parts = String(value).slice(0, 10).split('-');
            if (parts.length !== 3) return String(value);
            const month = MONTH_LABELS[parseInt(parts[1], 10) - 1] || '';
            return parseInt(parts[2], 10) + ' ' + month + ' ' + parts[0];
        }

        function formatClock(value) {
            if (!value) return '-';
            const date = new Date(value);
            if (isNaN(date.getTime())) return '-';
            return String(date.getHours()).padStart(2, '0') + ':' + String(date.getMinutes()).padStart(2, '0');
        }

        function updateRunningCount() {
            const countEl = document.getElementById('running-bookings-count');
            if (!countEl) return;
            countEl.textContent = document.querySelectorAll('#running-bookings-tbody tr').length + ' aktif';
        }

        // Tambahkan/perbarui baris ruangan aktif tanpa menunggu request ulang halaman.
        function upsertRunningRow(booking) {
            if (!booking || !booking.booking_code) return;

            const tbody = document.getElementById('running-bookings-tbody');
            if (!tbody) return;

            const rowId = 'running-' + booking.booking_code;
            let row = document.getElementById(rowId);

            if (!row) {
                row = document.createElement('tr');
                row.id = rowId;
                row.className = 'border-t border-border';
                tbody.appendChild(row);
            }

            row.textContent = '';

            const cells = [
                { text: booking.room || '-', className: 'py-2 font-medium' },
                { text: booking.booking_code, className: 'py-2' },
                { text: booking.customer || '-', className: 'py-2' },
                { text: formatBookingDate(booking.booking_date), className: 'py-2' },
                { text: booking.start_time || '-', className: 'py-2' },
                { text: booking.end_time || '-', className: 'py-2' },
                { text: formatClock(booking.checked_in_at), className: 'py-2' },
            ];

            cells.forEach(function (cell) {
                const td = document.createElement('td');
                td.className = cell.className;
                td.textContent = cell.text;
                row.appendChild(td);
            });

            const actionCell = document.createElement('td');
            actionCell.className = 'py-2';

            if (booking.ticket_id) {
                const form = document.createElement('form');
                form.method = 'post';
                form.action = checkOutUrlBase + '/' + booking.ticket_id + '/check-out';
                form.className = 'inline';
                form.style.display = 'inline';
                form.addEventListener('submit', function (event) {
                    if (!window.confirm('Check-out ruangan ' + (booking.room || '-') + '?')) {
                        event.preventDefault();
                    }
                });

                const token = document.createElement('input');
                token.type = 'hidden';
                token.name = '_token';
                token.value = csrfToken;
                form.appendChild(token);

                const button = document.createElement('button');
                button.type = 'submit';
                button.className = 'rounded bg-error px-3 py-1.5 text-xs font-medium text-error-foreground hover:bg-error/90';
                button.textContent = 'Check-out';
                form.appendChild(button);

                actionCell.appendChild(form);
            }

            row.appendChild(actionCell);

            const empty = document.getElementById('running-bookings-empty');
            const wrap = document.getElementById('running-bookings-table-wrap');
            if (empty) empty.classList.add('hidden');
            if (wrap) wrap.classList.remove('hidden');
            updateRunningCount();
        }

        /* ------------------------------ Listeners ------------------------------ */

        els.startBtn.addEventListener('click', function () {
            startScanner();
        });

        els.stopBtn.addEventListener('click', function () {
            stopScanner();
        });

        els.flashBtn.addEventListener('click', function () {
            toggleFlash();
        });

        els.completeDone.addEventListener('click', function () {
            resetScannerForNext();
        });

        els.bannerAction.addEventListener('click', function () {
            if (bannerActionHandler) bannerActionHandler();
        });

        els.checkInBtn.addEventListener('click', async function () {
            // Tombol "Selesai": reset kartu booking lalu langsung siap memindai tiket berikutnya.
            if (els.checkInBtn.dataset.mode === 'done') {
                resetScannerForNext();
                return;
            }

            if (!currentBooking || els.checkInBtn.disabled) return;

            els.checkInBtn.disabled = true;
            els.checkInBtn.textContent = 'Memproses...';

            try {
                const result = await postJson(checkInUrl(currentBooking.id), null);

                if (!result.ok) {
                    setMessage(result.message || 'Check-in gagal.', 'error');
                    els.checkInBtn.disabled = !currentBooking.can_check_in;
                    els.checkInBtn.dataset.mode = currentBooking.can_check_in ? 'checkin' : '';
                    els.checkInBtn.textContent = currentBooking.can_check_in ? 'Check-in' : 'Tidak dapat check-in';
                    return;
                }

                const booking = result.data.booking || currentBooking;
                currentBooking = booking;
                renderBooking({ success: true, booking: booking, checkInSucceeded: true });
                upsertRunningRow(booking);
                await refreshRunningList();
            } catch (error) {
                setMessage('Gagal melakukan check-in.', 'error');
                els.checkInBtn.disabled = false;
                els.checkInBtn.dataset.mode = 'checkin';
                els.checkInBtn.textContent = 'Check-in';
            }
        });

        els.manualForm.addEventListener('submit', function (event) {
            event.preventDefault();
            const code = els.manualCode.value.trim();
            if (!code) {
                setMessage('Masukkan kode booking.');
                return;
            }
            stopScanner();
            lookupCode(code);
        });

        window.addEventListener('resize', syncFrameSize);

        document.addEventListener('visibilitychange', function () {
            if (!scanner) return;

            if (document.hidden) {
                if (scanner.getState() === H5Q_SCANNING) {
                    pausedByVisibility = true;
                    pauseScanning();
                }
                return;
            }

            if (pausedByVisibility && !isBusy) {
                pausedByVisibility = false;
                resumeScanning();
            }
        });

        // Lepaskan kamera saat admin meninggalkan halaman.
        window.addEventListener('pagehide', function () {
            stopScanner();
        });

        window.addEventListener('beforeunload', function () {
            if (!scanner) return;
            try {
                scanner.stop();
            } catch (error) {
                /* abaikan */
            }
        });

        if (window.BookPlayEcho) {
            window.BookPlayEcho.private('channel.admin.tickets')
                .listen('.ticket.checked-in', function (event) {
                    refreshRunningList();
                    if (window.PlayBookToast) {
                        window.PlayBookToast.show('Check-in ' + (event.booking_code || '') + ' di ' + (event.room_name || '-'), 'success');
                    }
                })
                .listen('.ticket.checked-out', function (event) {
                    refreshRunningList();
                    if (window.PlayBookToast) {
                        window.PlayBookToast.show('Ruangan ' + (event.room_name || '-') + ' check-out otomatis (waktu habis)', 'info');
                    }
                });
        }

        /* -------------------------------- Init -------------------------------- */

        if (!window.Html5Qrcode) {
            els.statusText.textContent = 'Scanner tidak tersedia';
            els.startBtn.disabled = true;
            setMessage('Library pemindai QR tidak dapat dimuat. Muat ulang halaman.', 'error');
        }

        els.stopBtn.disabled = true;
        els.shell.dataset.camera = 'off';
        hideComplete();
        syncFrameSize();
        updateFlashUi();
        setScanState(SCAN_STATE.IDLE);
    })();
</script>
@endsection
