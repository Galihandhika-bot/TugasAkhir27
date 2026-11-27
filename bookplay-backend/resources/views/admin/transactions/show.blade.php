@extends('layouts.admin')
@section('title', 'Transaksi ' . $transaction->booking->booking_code)
@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <p class="text-sm text-text-muted">Detail transaksi dan booking terkait</p>
        <h2 class="text-2xl font-bold sm:text-3xl">{{ $transaction->booking->booking_code }}</h2>
    </div>
    <x-app-button href="{{ route('admin.transactions.index') }}" variant="secondary">
        <x-icon name="chevron-right" class="size-4 rotate-180" />
        Kembali ke transaksi
    </x-app-button>
</div>

<div class="grid gap-6 lg:grid-cols-2">
    <section class="rounded-xl border border-border bg-surface p-6 shadow-sm">
        <h3 class="mb-4 text-lg font-semibold">Detail transaksi</h3>
        <dl class="space-y-2 text-sm">
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">Kode booking</dt>
                <dd class="text-right font-medium">{{ $transaction->booking->booking_code }}</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">Pelanggan</dt>
                <dd class="text-right font-medium">{{ $transaction->booking->user?->name ?? '-' }} ({{ $transaction->booking->user?->email ?? '-' }})</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">Ruangan</dt>
                <dd class="text-right font-medium">{{ $transaction->booking->room?->name ?? '-' }}</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">Tanggal</dt>
                <dd class="text-right font-medium">{{ $transaction->booking->booking_date?->format('Y-m-d') }}</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">Waktu</dt>
                <dd class="text-right font-medium">{{ substr((string) $transaction->booking->start_time, 0, 5) }} - {{ substr((string) $transaction->booking->end_time, 0, 5) }} ({{ $transaction->booking->duration_hours }}h)</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">Metode pembayaran</dt>
                <dd class="text-right font-medium">{{ ucfirst($transaction->payment_method) }}</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">Jumlah transaksi</dt>
                <dd class="text-right font-medium">Rp{{ number_format($transaction->amount, 0, ',', '.') }}</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">Jumlah booking</dt>
                <dd class="text-right font-medium {{ $transaction->amount !== $transaction->booking->total_amount ? 'text-error' : '' }}>Rp{{ number_format($transaction->booking->total_amount, 0, ',', '.') }}</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">Status pembayaran</dt>
                <dd class="text-right font-medium">
                    <span class="rounded-full px-2.5 py-1 text-xs font-medium
                        {{ $transaction->payment_status === 'paid' ? 'bg-success/10 text-success' : ($transaction->payment_status === 'pending' ? 'bg-warning/10 text-warning' : 'bg-error/10 text-error') }}">
                        {{ ucfirst($transaction->payment_status) }}
                    </span>
                </dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">Tanggal bayar</dt>
                <dd class="text-right font-medium">{{ $transaction->paid_at?->format('Y-m-d H:i') ?? 'Belum bayar' }}</dd>
            </div>
            <div class="flex justify-between gap-4 border-t border-border pt-2">
                <dt class="text-text-muted">Dibuat</dt>
                <dd class="text-right">{{ $transaction->created_at?->format('Y-m-d H:i') }}</dd>
            </div>
        </dl>
    </section>

    <section class="space-y-4 rounded-xl border border-border bg-surface p-6 shadow-sm">
        <h3 class="text-lg font-semibold">Verifikasi pembayaran</h3>

        <form method="post" action="{{ route('admin.transactions.status', $transaction) }}" class="space-y-3 border-t border-border pt-4">
            @csrf
            @method('PATCH')
            <label class="block text-xs font-medium uppercase text-text-muted">Status pembayaran</label>
            <select name="payment_status" class="w-full rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                @foreach (['pending', 'paid', 'failed', 'refunded', 'expired'] as $s)
                    <option value="{{ $s }}" @selected($transaction->payment_status === $s)>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
            <label class="block text-xs font-medium uppercase text-text-muted mt-3">Metode pembayaran</label>
            <input name="payment_method" value="{{ $transaction->payment_method }}" class="w-full rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            <x-app-button type="submit" variant="success">
                <x-icon name="save" class="size-4" />
                Simpan perubahan
            </x-app-button>
        </form>

        <div class="border-t border-border pt-4">
            <h4 class="text-sm font-semibold uppercase text-text-muted mb-3">Tiket terkait</h4>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between gap-4 border-b border-border pb-2">
                    <dt class="text-text-muted">Status tiket</dt>
                    <dd class="text-right font-medium">{{ $transaction->booking->ticket?->status ?? 'unpaid' }}</dd>
                </div>
                <div class="flex justify-between gap-4 border-b border-border pb-2">
                    <dt class="text-text-muted">Kode tiket</dt>
                    <dd class="text-right font-medium">{{ $transaction->booking->ticket?->ticket_code ?? '-' }}</dd>
                </div>
                <div class="flex justify-between gap-4 border-b border-border pb-2">
                    <dt class="text-text-muted">Check-in</dt>
                    <dd class="text-right font-medium">{{ $transaction->booking->ticket?->checked_in_at?->format('Y-m-d H:i') ?? '-' }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-text-muted">Check-out</dt>
                    <dd class="text-right font-medium">{{ $transaction->booking->ticket?->checked_out_at?->format('Y-m-d H:i') ?? '-' }}</dd>
                </div>
            </dl>
        </div>
    </section>
</div>

@if ($transaction->booking->ticket && $transaction->booking->ticket->checked_in_at && !$transaction->booking->ticket->checked_out_at)
    <section class="mt-6 rounded-xl border border-border bg-surface p-6 shadow-sm">
        <form id="checkOutForm" action="{{ route('admin.tickets.check-out', $transaction->booking->ticket) }}" method="post" class="flex flex-col gap-3">
            @csrf
            <x-app-button type="submit" variant="danger">
                <x-icon name="log-out" class="size-4" />
                Check-out pelanggan
            </x-app-button>
        </form>
    </section>
@endif

<section class="mt-6 rounded-xl border border-border bg-surface p-6 shadow-sm">
    <h3 class="mb-3 text-lg font-semibold">F&B items</h3>
    @forelse ($transaction->booking->items as $item)
        <div class="flex justify-between border-b border-border py-2 text-sm">
            <span>{{ $item->item_name }} &times; {{ $item->quantity }} @ Rp{{ number_format($item->unit_price, 0, ',', '.') }}</span>
            <strong>Rp{{ number_format($item->subtotal, 0, ',', '.') }}</strong>
        </div>
    @empty
        <p class="text-sm text-text-muted">Tidak ada item F&B.</p>
    @endforelse
</section>

<script>
    document.getElementById('checkOutForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.target;
        const btn = form.querySelector('button[type="submit"]');
        btn.disabled = true;
        btn.textContent = 'Memproses...';
        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
            });
            const data = await res.json();
            if (!res.ok) {
                window.PlayBookToast?.show(data.message || 'Check-out gagal.', 'error');
                btn.disabled = false;
                btn.textContent = 'Check-out pelanggan';
                return;
            }
            window.PlayBookToast?.show(data.message || 'Check-out berhasil.', 'success');
            window.location.reload();
        } catch (err) {
            window.PlayBookToast?.show('Gagal melakukan check-out.', 'error');
            btn.disabled = false;
            btn.textContent = 'Check-out pelanggan';
        }
    });
</script>

<script>
    if (window.BookPlayEcho) {
        window.BookPlayEcho.private('channel.admin.transactions')
            .listen('.transaction.updated', (event) => {
                if (event.booking_code === '{{ $transaction->booking->booking_code }}') {
                    window.location.reload();
                }
            });
    }
</script>
@endsection
