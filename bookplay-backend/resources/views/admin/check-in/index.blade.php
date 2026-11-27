@extends('layouts.admin')
@section('title', 'Check-in')
@section('content')
<div class="mb-6">
    <p class="text-sm text-text-muted">Scan QR tiket yang sudah dibayar</p>
    <h2 class="text-2xl font-bold sm:text-3xl">Check-in</h2>
</div>

<div class="grid gap-6 lg:grid-cols-2">
    <div class="rounded-xl border border-border bg-surface p-5 shadow-sm">
        <div class="mb-4 flex items-center justify-between gap-3">
            <div>
                <h3 class="font-semibold">Scanner QR</h3>
                <p class="text-xs text-text-muted">Arahkan kamera ke QR pada tiket customer.</p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" id="start-scanner" class="rounded-lg bg-primary px-3 py-2 text-sm font-medium text-primary-foreground">Mulai kamera</button>
                <button type="button" id="stop-scanner" class="rounded-lg border border-border bg-surface px-3 py-2 text-sm font-medium">Stop</button>
                <span id="scanner-status" class="inline-flex items-center gap-1.5 rounded-full px-2 py-1 text-xs font-medium bg-surface border border-border text-text-secondary">
                    <span class="w-1.5 h-1.5 rounded-full bg-text-secondary"></span>
                    <span id="scanner-status-text">Siap scan</span>
                </span>
            </div>
        </div>
        <div id="qr-reader" class="min-h-[280px] overflow-hidden rounded-lg border border-border bg-white"></div>
        <p class="mt-2 text-xs text-text-muted">Jika kamera tidak tersedia, gunakan input manual di bawah.</p>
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

<section class="mt-6 rounded-xl border border-border bg-surface p-5 shadow-sm">
    <div class="mb-4 flex items-center justify-between">
        <div>
            <h3 class="font-semibold">Ruangan sedang berjalan</h3>
            <p class="text-xs text-text-muted">Booking yang sudah check-in dan belum check-out.</p>
        </div>
        <span class="rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold text-primary">{{ $runningBookings->count() }} aktif</span>
    </div>
    @if ($runningBookings->isEmpty())
        <p class="text-sm text-text-muted">Belum ada ruangan yang sedang berjalan.</p>
    @else
        <div class="overflow-x-auto">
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
    @endif
</section>

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
    const lookupUrl = "{{ route('admin.check-in.lookup') }}";
    const checkInUrl = (id) => "{{ url('/admin/bookings') }}/" + id + "/check-in";
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const headers = {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
    };

    let scanner = null;
    let currentBooking = null;

    const messageEl = document.getElementById('message');
    const resultEl = document.getElementById('booking-result');
    const checkInButton = document.getElementById('check-in-button');
    const scannerStatusDot = document.getElementById('scanner-status').querySelector('span');
    const scannerStatusText = document.getElementById('scanner-status-text');

    function setScannerStatus(available, text) {
        const el = document.getElementById('scanner-status');
        el.classList.remove('bg-primary/10', 'border-primary/30', 'text-primary', 'bg-error/10', 'border-error/30', 'text-error', 'bg-surface', 'border-border', 'text-text-secondary');
        if (available) {
            el.classList.add('bg-primary/10', 'border-primary/30', 'text-primary');
            scannerStatusDot.className = 'w-1.5 h-1.5 rounded-full bg-primary';
        } else {
            el.classList.add('bg-error/10', 'border-error/30', 'text-error');
            scannerStatusDot.className = 'w-1.5 h-1.5 rounded-full bg-error';
        }
        scannerStatusText.textContent = text;
    }

    function setMessage(text, type = 'error') {
        messageEl.textContent = text;
        messageEl.classList.remove('hidden', 'border-error/30', 'bg-error/5', 'text-error', 'border-success/30', 'bg-success/5', 'text-success', 'border-primary/30', 'bg-primary/5', 'text-primary');
        if (type === 'success') {
            messageEl.classList.add('border-success/30', 'bg-success/5', 'text-success');
        } else if (type === 'info') {
            messageEl.classList.add('border-primary/30', 'bg-primary/5', 'text-primary');
        } else {
            messageEl.classList.add('border-error/30', 'bg-error/5', 'text-error');
        }
    }

    async function stopScanner() {
        if (!scanner) return;
        const current = scanner;
        scanner = null;
        try {
            await current.stop();
            current.clear();
        } catch (error) {
        }
        setScannerStatus(!!window.Html5Qrcode, 'Siap scan');
    }

    async function startScanner() {
        if (!window.Html5Qrcode) {
            setScannerStatus(false, 'QR scan tidak tersedia');
            setMessage('Library scanner QR tidak tersedia.');
            return;
        }
        if (scanner) return;
        setScannerStatus(true, 'Memulai kamera...');
        scanner = new Html5Qrcode('qr-reader');
        try {
            await scanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 250, height: 250 } },
                (decodedText) => {
                    stopScanner();
                    lookupCode(decodedText);
                },
                () => {}
            );
            setScannerStatus(true, 'Sedang memindai');
            setMessage('Kamera aktif. Arahkan ke QR tiket.', 'info');
        } catch (error) {
            scanner = null;
            setScannerStatus(false, 'Kamera tidak tersedia');
            setMessage('Kamera tidak dapat diakses. Gunakan input manual.');
        }
    }

    async function lookupCode(code) {
        setMessage('Mencari booking...', 'info');
        try {
            const response = await fetch(lookupUrl, {
                method: 'POST',
                headers,
                body: JSON.stringify({ code }),
            });
            const data = await response.json();
            renderBooking(data);
        } catch (error) {
            setMessage('Gagal menghubungi server.');
        }
    }

    function renderBooking(data) {
        if (!data.success) {
            resultEl.classList.add('hidden');
            currentBooking = null;
            setMessage(data.message || 'Booking tidak ditemukan.');
            return;
        }

        currentBooking = data.booking;
        const booking = data.booking;

        document.getElementById('booking-code').textContent = booking.booking_code;
        document.getElementById('booking-customer').textContent = booking.customer || '-';
        document.getElementById('booking-room').textContent = booking.room || '-';
        document.getElementById('booking-date').textContent = booking.booking_date || '-';
        document.getElementById('booking-time').textContent = (booking.start_time || '-') + ' - ' + (booking.end_time || '-');
        document.getElementById('booking-duration').textContent = (booking.duration_hours || 0) + ' jam';
        document.getElementById('booking-payment').textContent = booking.payment_status || '-';
        document.getElementById('booking-status').textContent = booking.status || '-';
        document.getElementById('booking-checked-in').textContent = booking.checked_in_at
            ? 'Check-in: ' + booking.checked_in_at
            : 'Belum check-in.';

        if (booking.can_check_in) {
            checkInButton.disabled = false;
            checkInButton.textContent = 'Check-in';
        } else {
            checkInButton.disabled = true;
            checkInButton.textContent = booking.checked_in_at ? 'Sudah check-in' : 'Tidak dapat check-in';
        }

        resultEl.classList.remove('hidden');
        setMessage(booking.checked_in_at ? 'Booking sudah check-in.' : 'Booking ditemukan. Siap check-in.', booking.checked_in_at ? 'info' : 'success');
    }

    checkInButton.addEventListener('click', async () => {
        if (!currentBooking) return;
        checkInButton.disabled = true;
        checkInButton.textContent = 'Memproses...';
        try {
            const response = await fetch(checkInUrl(currentBooking.id), {
                method: 'POST',
                headers,
            });
            const data = await response.json();
            if (!response.ok) {
                setMessage(data.message || 'Check-in gagal.');
                renderBooking(data);
                return;
            }
            renderBooking(data);
            setMessage('Check-in berhasil.', 'success');
            setTimeout(() => window.location.reload(), 1200);
        } catch (error) {
            setMessage('Gagal melakukan check-in.');
            checkInButton.disabled = false;
            checkInButton.textContent = 'Check-in';
        }
    });

    document.getElementById('start-scanner').addEventListener('click', startScanner);
    document.getElementById('stop-scanner').addEventListener('click', stopScanner);

    document.getElementById('manual-form').addEventListener('submit', (event) => {
        event.preventDefault();
        const code = document.getElementById('manual-code').value.trim();
        if (!code) {
            setMessage('Masukkan kode booking.');
            return;
        }
        stopScanner();
        lookupCode(code);
    });

    // Indicator awal status scan QR saat halaman dimuat
    setScannerStatus(!!window.Html5Qrcode, window.Html5Qrcode ? 'Siap scan' : 'QR scan tidak tersedia');

    if (window.BookPlayEcho) {
        window.BookPlayEcho.private('channel.admin.tickets')
            .listen('.ticket.checked-out', (event) => {
                const row = document.getElementById('running-' + event.booking_code);
                if (row) {
                    row.remove();
                }
                const countEl = document.querySelector('.bg-primary\\/10');
                if (countEl) {
                    const remaining = document.querySelectorAll('#running-bookings-tbody tr').length;
                    countEl.textContent = remaining + ' aktif';
                }
                window.PlayBookToast?.show('Ruangan '+event.room_name+' check-out otomatis (waktu habis)', 'info');
            });
    }
</script>
@endsection