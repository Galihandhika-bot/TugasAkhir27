<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Events\BookingCreated;
use App\Events\BookingUpdated;
use App\Http\Requests\Api\RescheduleBookingRequest;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\BookingReschedule;
use App\Models\Bundle;
use App\Models\Closure;
use App\Models\FnbCategory;
use App\Models\IdempotencyKey;
use App\Models\OperatingHour;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Models\RoomFacility;
use App\Services\AppSettings;
use App\Models\Ticket;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class PlayBookController extends Controller
{
    public function rooms(Request $request): JsonResponse
    {
        $branch = $this->resolveBranch($request);

        $rooms = Room::query()
            ->where(fn ($query) => $query->where('branch_id', $branch->id)->orWhereNull('branch_id'))
            ->with(['category', 'photos'])
            ->where('status', 'Available')
            ->where('is_closed', false)
            ->where('quantity', '>', 0)
            ->orderByRaw("CASE type WHEN 'REGULAR' THEN 1 WHEN 'DELUXE' THEN 2 WHEN 'VVIP' THEN 3 ELSE 4 END")
            ->paginate(50);

        $rooms->getCollection()->transform(fn (Room $room) => $this->roomPayload($room));

        return response()->json(['data' => $rooms]);
    }

    /** Room JSON plus its photo gallery, used by the Android room detail screen. */
    private function roomPayload(Room $room): array
    {
        return array_merge($room->toArray(), [
            'photos' => $room->photosForApi(),
            'cover_url' => $room->coverUrl(),
        ]);
    }

    public function availableRooms(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'booking_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'duration_hours' => ['required', 'integer', 'min:1', 'max:24'],
        ]);

        $branch = $this->resolveBranch($request);

        $date = Carbon::createFromFormat('Y-m-d', $validated['booking_date']);
        $operatingHour = OperatingHour::query()
            ->where(fn ($query) => $query->where('branch_id', $branch->id)->orWhereNull('branch_id'))
            ->where('day_of_week', $date->dayOfWeek)
            ->first();

        if ($operatingHour === null) {
            throw ValidationException::withMessages([
                'booking_date' => 'Jam operasional belum diatur untuk tanggal tersebut.',
            ]);
        }

        if (!$operatingHour->is_open || $operatingHour->open_time === null || $operatingHour->close_time === null) {
            throw ValidationException::withMessages([
                'booking_date' => "Tempat tutup pada {$operatingHour->day_name}.",
            ]);
        }

        $openTime = substr((string) $operatingHour->open_time, 0, 5);
        $closeTime = substr((string) $operatingHour->close_time, 0, 5);
        $startTime = substr($validated['start_time'], 0, 5);
        $start = Carbon::createFromFormat('Y-m-d H:i', $validated['booking_date'].' '.$startTime);
        $end = (clone $start)->addHours((int) $validated['duration_hours']);

        if ($end->format('Y-m-d') !== $start->format('Y-m-d')) {
            throw ValidationException::withMessages([
                'start_time' => 'Booking tidak boleh melewati tengah malam.',
            ]);
        }

        $endTime = $end->format('H:i');
        if ($startTime < $openTime || $endTime > $closeTime) {
            throw ValidationException::withMessages([
                'start_time' => "Pilih jam mulai antara {$openTime} dan {$closeTime}.",
            ]);
        }

        // B4: tanggal yang ditutup cabang/room tidak menawarkan slot.
        $closures = app(\App\Services\ClosureService::class);
        if ($reason = $closures->blockReason($branch->id, null, $validated['booking_date'])) {
            throw ValidationException::withMessages(['booking_date' => $reason]);
        }

        $closedRoomIds = \App\Models\Closure::query()
            ->where('branch_id', $branch->id)
            ->whereNotNull('room_id')
            ->whereDate('date', $validated['booking_date'])
            ->pluck('room_id')
            ->all();

        $runningCounts = Ticket::query()
            ->join('bookings', 'bookings.id', '=', 'tickets.booking_id')
            ->where('bookings.branch_id', $branch->id)
            ->whereNotNull('tickets.checked_in_at')
            ->whereNull('tickets.checked_out_at')
            ->whereNotIn('bookings.status', ['cancelled', 'completed'])
            ->selectRaw('bookings.room_id as room_id, COUNT(*) as total')
            ->groupBy('bookings.room_id')
            ->pluck('total', 'room_id');

        $rooms = Room::query()
            ->where(fn ($query) => $query->where('branch_id', $branch->id)->orWhereNull('branch_id'))
            ->with(['category', 'photos'])
            ->where('status', 'Available')
            ->where('is_closed', false)
            ->when($closedRoomIds !== [], fn ($query) => $query->whereNotIn('id', $closedRoomIds))
            ->withCount(['bookings as active_bookings_count' => function ($query) use ($validated, $startTime, $endTime): void {
                $query->where('booking_date', $validated['booking_date'])
                    ->whereNotIn('status', ['cancelled', 'completed'])
                    ->where('start_time', '<', $endTime.':00')
                    ->where('end_time', '>', $startTime.':00');
            }])
            ->orderByRaw("CASE type WHEN 'REGULAR' THEN 1 WHEN 'DELUXE' THEN 2 WHEN 'VVIP' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->get()
            ->filter(fn (Room $room): bool => ($room->quantity - (int) ($runningCounts[$room->id] ?? 0)) > $room->active_bookings_count)
            ->map(function (Room $room) use ($runningCounts): Room {
                $running = (int) ($runningCounts[$room->id] ?? 0);
                $room->setAttribute('remaining', max(0, $room->quantity - $running - $room->active_bookings_count));

                return $room;
            })
            ->values();

        return response()->json([
            'data' => $rooms->map(fn (Room $room) => $this->roomPayload($room))->values(),
            'meta' => [
                'booking_date' => $validated['booking_date'],
                'start_time' => $startTime,
                'end_time' => $endTime,
                'duration_hours' => $validated['duration_hours'],
                'open_time' => $openTime,
                'close_time' => $closeTime,
            ],
        ]);
    }

    public function roomCategories(): JsonResponse
    {
        return response()->json(['data' => RoomCategory::query()
            ->where('is_active', true)
            ->with(['activeFacilities' => fn ($q) => $q->orderBy('sort_order')])
            ->orderBy('name')
            ->get([
                'id', 'name', 'tv_size_inch', 'playstation_count', 'controller_count',
                'seat_type', 'description', 'privacy_type', 'additional_facilities'
            ])]);
    }

    public function roomCategoryDetail(Request $request, RoomCategory $roomCategory): JsonResponse
    {
        abort_unless($roomCategory->is_active, 404);

        $roomCategory->load(['activeFacilities' => fn ($q) => $q->orderBy('sort_order')]);

        return response()->json(['data' => $roomCategory->only([
            'id', 'name', 'tv_size_inch', 'playstation_count', 'controller_count',
            'seat_type', 'description', 'privacy_type', 'additional_facilities'
        ]) + ['facilities' => $roomCategory->activeFacilities->map(fn ($f) => $f->only([
            'id', 'name', 'description', 'icon', 'sort_order'
        ]))]]);
    }

    public function categories(Request $request): JsonResponse
    {
        $branch = $this->resolveBranch($request);

        return response()->json(['data' => FnbCategory::query()->where('is_active', true)->with([
            'items' => fn ($query) => $query->where(fn ($inner) => $inner->where('branch_id', $branch->id)->orWhereNull('branch_id'))
                ->where('is_available', true)
                ->where('quantity', '>', 0),
        ])->get()]);
    }

    public function bundles(Request $request): JsonResponse
    {
        $branch = $this->resolveBranch($request);

        return response()->json(['data' => Bundle::query()
            ->where(fn ($query) => $query->where('branch_id', $branch->id)->orWhereNull('branch_id'))
            ->with(['category', 'fnbItems'])
            ->where('is_active', true)
            ->get()]);
    }

    public function operatingHours(Request $request): JsonResponse
    {
        $branch = $this->resolveBranch($request);

        return response()->json(['data' => OperatingHour::query()
            ->where(fn ($query) => $query->where('branch_id', $branch->id)->orWhereNull('branch_id'))
            ->orderBy('day_of_week')
            ->get()]);
    }

    /**
     * Tanggal tutup mendatang untuk Beranda pelanggan.
     *
     * Admin menambah hari libur lewat panel admin; pelanggan harus langsung melihatnya
     * di Beranda tanpa menebak saat memilih tanggal booking. Hanya penutupan tingkat
     * cabang (`room_id` null) yang ditampilkan karena itu yang menghentikan semua room.
     */
    public function closures(Request $request): JsonResponse
    {
        $branch = $this->resolveBranch($request);

        $closures = Closure::query()
            ->where('branch_id', $branch->id)
            ->whereNull('room_id')
            ->whereDate('date', '>=', Carbon::now()->toDateString())
            ->orderBy('date')
            ->limit(10)
            ->get();

        return response()->json(['data' => $closures->map(fn (Closure $closure) => [
            'id' => $closure->id,
            'date' => $closure->date?->toDateString(),
            'reason' => $closure->reason,
            'branch_id' => $branch->id,
            'branch_name' => $branch->name,
        ])->values()]);
    }

    /**
     * Pengaturan aplikasi untuk halaman "Tentang PlayBook" di aplikasi pelanggan.
     * Publik (tanpa token) karena teks kebijakan juga perlu tampil sebelum login.
     */
    public function appSettings(AppSettings $settings): JsonResponse
    {
        return response()->json(['data' => $settings->all()]);
    }

    public function profile(Request $request): JsonResponse
    {        $validated = $request->validate(['name' => ['sometimes', 'required', 'string', 'max:255']]);
        $user = $request->user();
        if (array_key_exists('name', $validated)) {
            $user->update(['name' => $validated['name']]);
        }

        return response()->json(['data' => $user->fresh()->only(['id', 'name', 'email', 'role', 'status'])]);
    }

    public function bookings(Request $request): JsonResponse
    {
        $bookings = $request->user()->bookings()
            ->with(['room.photos', 'bundle', 'items', 'transaction', 'ticket', 'branch'])
            ->latest()
            ->paginate(20);

        $bookings->getCollection()->transform(function (Booking $booking): array {
            $data = $booking->toArray();

            if ($booking->room !== null) {
                $data['room'] = array_merge($booking->room->toArray(), [
                    'photos' => $booking->room->photosForApi(),
                    'cover_url' => $booking->room->coverUrl(),
                ]);
            }

            $data['branch'] = $booking->branch?->only(['id', 'code', 'name', 'city', 'address', 'phone']);

            return $data;
        });

        return response()->json(['data' => $bookings]);
    }

    public function transactions(Request $request): JsonResponse
    {
        $transactions = Transaction::query()
            ->whereHas('booking', fn ($query) => $query->where('user_id', $request->user()->id))
            ->with(['booking.room', 'booking.ticket', 'booking.branch'])
            ->latest()
            ->paginate(20);

        return response()->json(['data' => $transactions]);
    }

    public function tickets(Request $request): JsonResponse
    {
        $tickets = Ticket::query()
            ->whereHas('booking', fn ($query) => $query->where('user_id', $request->user()->id))
            ->with(['booking.room', 'booking.transaction', 'booking.branch'])
            ->latest()
            ->paginate(20);

        return response()->json(['data' => $tickets]);
    }

    public function showTicket(Request $request, Ticket $ticket): JsonResponse
    {
        abort_unless($ticket->booking()->where('user_id', $request->user()->id)->exists(), 404);

        return response()->json(['data' => $ticket->load(['booking.room', 'booking.bundle', 'booking.items', 'booking.transaction', 'booking.branch'])]);
    }

    public function bookingTransaction(Request $request, Booking $booking): JsonResponse
    {
        abort_unless($booking->user_id === $request->user()->id, 404);

        $transaction = $booking->transaction()->with(['booking.room', 'booking.ticket', 'booking.branch'])->firstOrFail();

        return response()->json(['data' => $transaction]);
    }

    public function bookingTicket(Request $request, Booking $booking): JsonResponse
    {
        abort_unless($booking->user_id === $request->user()->id, 404);

        $ticket = $booking->ticket()->with(['booking.room', 'booking.bundle', 'booking.items', 'booking.transaction', 'booking.branch'])->firstOrFail();

        return response()->json(['data' => $ticket]);
    }

    public function storeBooking(Request $request): JsonResponse
    {
        $validated = $request->validate([
            // Mode paket (bundle tanpa room_id) menentukan room, jam, dan durasi sendiri.
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'booking_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'duration_hours' => ['nullable', 'integer', 'min:1', 'max:24'],
            'payment_method' => ['required', 'string', 'max:50'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'bundle_id' => ['nullable', 'integer', 'exists:bundles,id'],
            'items' => ['array'],
            'items.*.fnb_item_id' => ['required', 'integer', 'exists:fnb_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $packageMode = empty($validated['room_id']) && !empty($validated['bundle_id']);
        $branch = $this->resolveBranch($request);

        if (! $packageMode && (empty($validated['room_id']) || empty($validated['start_time']) || empty($validated['end_time']) || empty($validated['duration_hours']))) {
            throw ValidationException::withMessages([
                'room_id' => 'Pilih ruangan, jam mulai, dan durasi terlebih dahulu.',
            ]);
        }

        if ($packageMode) {
            $package = Bundle::query()->findOrFail($validated['bundle_id']);
            if (! $package->is_active) {
                throw ValidationException::withMessages(['bundle_id' => 'Paket ini sedang tidak tersedia.']);
            }
            if ($package->branch_id !== null && (int) $package->branch_id !== $branch->id) {
                throw ValidationException::withMessages(['bundle_id' => 'Paket bukan milik cabang yang dipilih.']);
            }
            $operating = OperatingHour::query()
                ->where(fn ($query) => $query->where('branch_id', $branch->id)->orWhereNull('branch_id'))
                ->where('day_of_week', Carbon::createFromFormat('Y-m-d', $validated['booking_date'])->dayOfWeek)
                ->first();

            if ($operating === null || ! $operating->is_open) {
                throw ValidationException::withMessages(['booking_date' => 'Tempat tutup pada tanggal yang dipilih.']);
            }

            $openTime = substr((string) $operating->open_time, 0, 5);
            $closeTime = substr((string) $operating->close_time, 0, 5);
            $packageDuration = max(1, (int) ($package->duration_hours ?: 2));
            // Customer memilih jam mulai setelah memilih tanggal; kalau tidak dikirim,
            // paket dimulai saat tempat buka.
            $packageStart = Carbon::createFromFormat('H:i', $validated['start_time'] ?? $openTime);
            $packageEnd = $packageStart->copy()->addHours($packageDuration);

            $crossesMidnight = $packageEnd->format('H:i') <= $packageStart->format('H:i');
            if ($crossesMidnight || $packageStart->format('H:i') < $openTime || $packageEnd->format('H:i') > $closeTime) {
                throw ValidationException::withMessages([
                    'start_time' => "Jam main paket harus di antara {$openTime} dan {$closeTime} (durasi {$packageDuration} jam).",
                ]);
            }

            $validated['duration_hours'] = $packageDuration;
            $validated['start_time'] = $packageStart->format('H:i');
            $validated['end_time'] = $packageEnd->format('H:i');

            $candidateRooms = Room::query()
                ->where(fn ($query) => $query->where('branch_id', $branch->id)->orWhereNull('branch_id'))
                ->where('type', $package->room_type)
                ->where('status', 'Available')
                ->where('is_closed', false)
                ->orderBy('id')
                ->get();

            $selectedRoom = null;
            foreach ($candidateRooms as $candidate) {
                $booked = Booking::query()
                    ->where('room_id', $candidate->id)
                    ->where('booking_date', $validated['booking_date'])
                    ->whereNotIn('status', ['cancelled', 'completed'])
                    ->where('start_time', '<', $validated['end_time'])
                    ->where('end_time', '>', $validated['start_time'])
                    ->count();
                $running = Ticket::query()
                    ->join('bookings', 'bookings.id', '=', 'tickets.booking_id')
                    ->where('bookings.room_id', $candidate->id)
                    ->whereNotNull('tickets.checked_in_at')
                    ->whereNull('tickets.checked_out_at')
                    ->whereNotIn('bookings.status', ['cancelled', 'completed'])
                    ->count();

                if ($candidate->quantity > 0 && ($booked + $running) < $candidate->quantity) {
                    $selectedRoom = $candidate;
                    break;
                }
            }

            if ($selectedRoom === null) {
                throw ValidationException::withMessages([
                    'bundle_id' => 'Semua ruangan untuk paket ini sudah dipesan pada jadwal tersebut.',
                ]);
            }

            $validated['room_id'] = $selectedRoom->id;
        }

        $start = Carbon::createFromFormat('H:i', $validated['start_time']);
        $end = Carbon::createFromFormat('H:i', $validated['end_time']);
        if ($end->lessThanOrEqualTo($start)) {
            throw ValidationException::withMessages([
                'end_time' => 'Booking tidak boleh melewati tengah malam; jam selesai harus setelah jam mulai.',
            ]);
        }
        $durationMinutes = $start->diffInMinutes($end);
        if ($durationMinutes % 60 !== 0 || intdiv($durationMinutes, 60) !== $validated['duration_hours']) {
            throw ValidationException::withMessages([
                'duration_hours' => 'Durasi harus sesuai dengan jam mulai dan jam selesai yang dipilih.',
            ]);
        }
        $bookingDate = Carbon::createFromFormat('Y-m-d', $validated['booking_date']);
        if ($bookingDate->isPast() && !$bookingDate->isToday()) {
            throw ValidationException::withMessages(['booking_date' => 'Tanggal booking tidak boleh di masa lalu.']);
        }
        if ($bookingDate->isToday() && $start->isPast()) {
            throw ValidationException::withMessages(['start_time' => 'Jam mulai yang dipilih sudah lewat.']);
        }
        $maxDate = Carbon::today()->addDays(7);
        if ($bookingDate->gt($maxDate)) {
            throw ValidationException::withMessages(['booking_date' => 'Booking hanya dapat dibuat maksimal 1 minggu ke depan.']);
        }

        $idempotencyKey = $request->header('Idempotency-Key');
        if ($replayed = $this->replayIdempotent($request, 'bookings.store', $idempotencyKey)) {
            return $replayed;
        }

        $booking = DB::transaction(function () use ($validated, $request, $packageMode, $branch): Booking {
            $room = Room::query()->lockForUpdate()->findOrFail($validated['room_id']);
            if ($room->branch_id !== null && (int) $room->branch_id !== $branch->id) {
                throw ValidationException::withMessages(['room_id' => 'Ruangan bukan milik cabang yang dipilih.']);
            }
            if ($room->is_closed || $room->status !== 'Available') {
                throw ValidationException::withMessages(['room_id' => 'Ruangan tidak tersedia.']);
            }

            // B4: cabang/room yang ditutup pada tanggal ini tidak bisa dibooking.
            $closureReason = app(\App\Services\ClosureService::class)
                ->blockReason($branch->id, (int) $room->id, $validated['booking_date']);
            if ($closureReason !== null) {
                throw ValidationException::withMessages(['booking_date' => $closureReason]);
            }

            $operatingHour = OperatingHour::query()
                ->where(fn ($query) => $query->where('branch_id', $branch->id)->orWhereNull('branch_id'))
                ->where('day_of_week', Carbon::createFromFormat('Y-m-d', $validated['booking_date'])->dayOfWeek)
                ->first();
            if ($operatingHour === null || !$operatingHour->is_open) {
                throw ValidationException::withMessages(['booking_date' => 'Tempat tutup pada tanggal yang dipilih.']);
            }
            $openTime = substr((string) $operatingHour->open_time, 0, 5);
            $closeTime = substr((string) $operatingHour->close_time, 0, 5);
            if ($validated['start_time'] < $openTime || $validated['end_time'] > $closeTime) {
                throw ValidationException::withMessages(['booking_date' => 'Jam yang dipilih di luar jam operasional.']);
            }

            $activeBookings = Booking::query()
                ->where('room_id', $room->id)
                ->where('booking_date', $validated['booking_date'])
                ->whereNotIn('status', ['cancelled', 'completed'])
                ->where('start_time', '<', $validated['end_time'])
                ->where('end_time', '>', $validated['start_time'])
                ->count();
            $runningCount = Ticket::query()
                ->join('bookings', 'bookings.id', '=', 'tickets.booking_id')
                ->where('bookings.room_id', $room->id)
                ->whereNotNull('tickets.checked_in_at')
                ->whereNull('tickets.checked_out_at')
                ->whereNotIn('bookings.status', ['cancelled', 'completed'])
                ->count();
            if ($room->quantity <= 0) {
                throw ValidationException::withMessages(['room_id' => 'Stok ruangan habis.']);
            }
            if (($activeBookings + $runningCount) >= $room->quantity) {
                throw ValidationException::withMessages(['room_id' => 'Semua unit ruangan sudah dibooking atau sedang dipakai.']);
            }

            $bundle = !empty($validated['bundle_id']) ? Bundle::findOrFail($validated['bundle_id']) : null;
            if ($bundle && $bundle->branch_id !== null && (int) $bundle->branch_id !== $branch->id) {
                throw ValidationException::withMessages(['bundle_id' => 'Paket bukan milik cabang yang dipilih.']);
            }
            if ($bundle && (!$bundle->is_active || $bundle->room_type !== $room->type)) {
                throw ValidationException::withMessages(['bundle_id' => 'Paket yang dipilih tidak tersedia untuk ruangan ini.']);
            }
            $items = collect($validated['items'] ?? [])->map(function (array $item) use ($branch) {
                $fnbItem = \App\Models\FnbItem::query()
                    ->where(fn ($query) => $query->where('branch_id', $branch->id)->orWhereNull('branch_id'))
                    ->lockForUpdate()
                    ->find($item['fnb_item_id']);

                if ($fnbItem === null) {
                    throw ValidationException::withMessages([
                        'items' => 'Item F&B bukan milik cabang yang dipilih.',
                    ]);
                }

                if (! $fnbItem->is_available) {
                    throw ValidationException::withMessages([
                        "items.{$fnbItem->id}" => "Item {$fnbItem->name} sedang tidak tersedia.",
                    ]);
                }

                if ($fnbItem->quantity < $item['quantity']) {
                    throw ValidationException::withMessages([
                        "items.{$fnbItem->id}" => "Stock for {$fnbItem->name} is not enough ({$fnbItem->quantity} left).",
                    ]);
                }

                return $fnbItem->setAttribute('requested_quantity', $item['quantity']);
            });
            $fnbSubtotal = $items->sum(fn ($item) => $item->price * $item->requested_quantity);
            // Paket sudah termasuk room, jadi mode paket tidak menagih sewa room lagi.
            $roomTotal = $packageMode ? 0 : $room->price_per_hour * $validated['duration_hours'];
            $bundlePrice = $bundle?->price ?? 0;
            $booking = $request->user()->bookings()->create([
                'booking_code' => 'BK-'.strtoupper(Str::random(10)),
                'branch_id' => $branch->id,
                'room_id' => $room->id,
                'bundle_id' => $bundle?->id,
                'booking_date' => $validated['booking_date'],
                'start_time' => $validated['start_time'],
                'end_time' => $validated['end_time'],
                'duration_hours' => $validated['duration_hours'],
                'room_price_per_hour' => $room->price_per_hour,
                'fnb_subtotal' => $fnbSubtotal,
                'bundle_price' => $bundlePrice,
                'total_amount' => $roomTotal + $fnbSubtotal + $bundlePrice,
                'status' => 'pending',
            ]);

            // Akun pelanggan tanpa cabang otomatis mengikuti cabang booking pertamanya.
            if ($request->user()->branch_id === null) {
                $request->user()->update(['branch_id' => $branch->id]);
            }

            foreach ($items as $item) {
                $booking->items()->create([
                    'fnb_item_id' => $item->id,
                    'item_name' => $item->name,
                    'unit_price' => $item->price,
                    'quantity' => $item->requested_quantity,
                    'subtotal' => $item->price * $item->requested_quantity,
                ]);
                $item->decrement('quantity', $item->requested_quantity);
            }
            $booking->transaction()->create([
                'payment_status' => 'pending',
                'payment_method' => $validated['payment_method'],
                'amount' => $booking->total_amount,
            ]);
            $booking->ticket()->create(['status' => 'unpaid']);

            return $booking;
        });

        $booking->load(['room', 'bundle', 'items', 'transaction', 'ticket', 'branch']);
        // Broadcasting is best-effort: a broken realtime server must never fail the booking.
        try {
            broadcast(new BookingCreated($booking))->toOthers();
        } catch (\Throwable $e) {
            \Log::warning('Booking broadcast skipped: '.$e->getMessage());
        }

        $payload = $this->bookingPayload($booking);
        $this->rememberIdempotent($request, 'bookings.store', $idempotencyKey, $payload, 201);

        return response()->json($payload, 201);
    }

    public function cancelBooking(Request $request, Booking $booking): JsonResponse
    {
        abort_unless($booking->user_id === $request->user()->id, 404);

        $idempotencyKey = $request->header('Idempotency-Key');
        if ($replayed = $this->replayIdempotent($request, 'bookings.cancel', $idempotencyKey)) {
            return $replayed;
        }

        DB::transaction(function () use ($booking): void {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            if (!in_array($locked->status, ['pending', 'confirmed'], true)) {
                throw ValidationException::withMessages(['booking' => 'Booking ini tidak bisa dibatalkan.']);
            }
            $locked->update(['status' => 'cancelled']);

            foreach ($locked->items as $item) {
                \App\Models\FnbItem::query()->whereKey($item->fnb_item_id)->increment('quantity', $item->quantity);
            }
        });

        $payload = $this->bookingPayload($booking->fresh());
        $this->rememberIdempotent($request, 'bookings.cancel', $idempotencyKey, $payload, 200);

        try {
            broadcast(new BookingUpdated($booking))->toOthers();
        } catch (\Throwable $e) {
            \Log::warning('Booking cancel broadcast skipped: '.$e->getMessage());
        }

        return response()->json($payload);
    }

    public function rescheduleBooking(RescheduleBookingRequest $request, Booking $booking): JsonResponse
    {
        abort_unless($booking->user_id === $request->user()->id, 404);

        $validated = $request->validated();
        $idempotencyKey = $request->header('Idempotency-Key');
        if ($replayed = $this->replayIdempotent($request, 'bookings.reschedule', $idempotencyKey)) {
            return $replayed;
        }

        $booking = DB::transaction(function () use ($request, $booking, $validated): Booking {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            if (!in_array($locked->status, ['pending', 'confirmed'], true)) {
                throw ValidationException::withMessages(['booking' => 'Booking ini tidak bisa dijadwalkan ulang.']);
            }
            if ($locked->transaction?->payment_status === 'refunded') {
                throw ValidationException::withMessages(['booking' => 'Booking tidak bisa dijadwalkan ulang karena pembayaran sudah dikembalikan.']);
            }

            $oldStartAt = Carbon::createFromFormat(
                'Y-m-d H:i',
                $locked->booking_date->toDateString().' '.substr((string) $locked->start_time, 0, 5)
            );
            $now = Carbon::now();
            if ($now->greaterThan($oldStartAt->copy()->subHours(3))) {
                throw ValidationException::withMessages([
                    'start_time' => 'Reschedule hanya dapat dilakukan paling lambat 3 jam sebelum waktu main.',
                ]);
            }

            $startAt = Carbon::createFromFormat('Y-m-d H:i', $validated['booking_date'].' '.$validated['start_time']);
            if ($startAt->lessThanOrEqualTo($now)) {
                throw ValidationException::withMessages(['booking_date' => 'Jadwal baru tidak boleh di masa lalu.']);
            }

            $endAt = $startAt->copy()->addHours($locked->duration_hours);
            if ($endAt->toDateString() !== $startAt->toDateString()) {
                throw ValidationException::withMessages(['start_time' => 'Booking tidak boleh melewati tengah malam.']);
            }
            $endTime = $endAt->format('H:i');

            $operatingHour = OperatingHour::query()
                ->where('day_of_week', $startAt->dayOfWeek)
                ->first();
            if ($operatingHour === null || !$operatingHour->is_open) {
                throw ValidationException::withMessages(['booking_date' => 'Tempat tutup pada tanggal yang dipilih.']);
            }
            $openTime = substr((string) $operatingHour->open_time, 0, 5);
            $closeTime = substr((string) $operatingHour->close_time, 0, 5);
            if ($validated['start_time'] < $openTime || $endTime > $closeTime) {
                throw ValidationException::withMessages(['booking_date' => 'Jam yang dipilih di luar jam operasional.']);
            }

            $room = Room::query()->lockForUpdate()->findOrFail($locked->room_id);
            if ($room->is_closed || $room->status !== 'Available') {
                throw ValidationException::withMessages(['room_id' => 'Ruangan tidak tersedia.']);
            }

            $activeBookings = Booking::query()
                ->where('room_id', $room->id)
                ->where('booking_date', $validated['booking_date'])
                ->where('id', '!=', $locked->id)
                ->whereNotIn('status', ['cancelled', 'completed'])
                ->where('start_time', '<', $endTime)
                ->where('end_time', '>', $validated['start_time'])
                ->count();
            if ($activeBookings >= $room->quantity) {
                throw ValidationException::withMessages(['room_id' => 'Semua unit ruangan sudah dibooking pada jam tersebut.']);
            }

            BookingReschedule::query()->create([
                'booking_id' => $locked->id,
                'old_booking_date' => $locked->booking_date->toDateString(),
                'old_start_time' => substr((string) $locked->start_time, 0, 5),
                'old_end_time' => substr((string) $locked->end_time, 0, 5),
                'new_booking_date' => $validated['booking_date'],
                'new_start_time' => $validated['start_time'],
                'new_end_time' => $endTime,
                'created_by' => $request->user()->id,
            ]);

            $locked->update([
                'booking_date' => $validated['booking_date'],
                'start_time' => $validated['start_time'],
                'end_time' => $endTime,
            ]);

            return $locked;
        });

        $booking->load(['room', 'bundle', 'items', 'transaction', 'ticket']);
        $payload = $this->bookingPayload($booking);
        $this->rememberIdempotent($request, 'bookings.reschedule', $idempotencyKey, $payload, 200);

        try {
            broadcast(new BookingUpdated($booking))->toOthers();
        } catch (\Throwable $e) {
            \Log::warning('Booking reschedule broadcast skipped: '.$e->getMessage());
        }

        return response()->json($payload);
    }

    /**
     * One serialization path for booking responses and idempotent replays, so a retried
     * request returns byte-identical JSON. Also exposes room photos for the mobile cards.
     */
    private function bookingPayload(Booking $booking): array
    {
        $booking->loadMissing(['user', 'room.photos', 'bundle', 'items', 'transaction', 'ticket', 'branch']);

        $data = $booking->toArray();

        if ($booking->room !== null) {
            $data['room'] = array_merge($booking->room->toArray(), [
                'photos' => $booking->room->photosForApi(),
                'cover_url' => $booking->room->coverUrl(),
            ]);
        }

        $data['branch'] = $booking->branch?->only(['id', 'code', 'name', 'city', 'address', 'phone']);

        return ['data' => $data];
    }

    public function branches(): JsonResponse
    {
        return response()->json(['data' => Branch::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'address', 'city', 'phone', 'is_active', 'timezone'])]);
    }

    public function branchDetail(Branch $branch): JsonResponse
    {
        abort_unless($branch->is_active, 404);

        return response()->json(['data' => array_merge($branch->only([
            'id', 'code', 'name', 'address', 'city', 'phone', 'is_active', 'timezone',
        ]), [
            'operating_hours' => OperatingHour::query()
                ->where('branch_id', $branch->id)
                ->orderBy('day_of_week')
                ->get(['day_of_week', 'open_time', 'close_time', 'is_open']),
        ])]);
    }

    /**
     * Cabang yang dipakai request: parameter `branch_id`, atau cabang aktif pertama
     * (perilaku lama sebelum aplikasi mengirim branch_id).
     */
    private function resolveBranch(Request $request): Branch
    {
        $requested = $request->query('branch_id', $request->input('branch_id'));

        if ($requested !== null && $requested !== '') {
            $branch = Branch::query()->where('is_active', true)->find((int) $requested);

            if ($branch === null) {
                throw ValidationException::withMessages([
                    'branch_id' => 'Cabang tidak ditemukan atau sedang tidak aktif.',
                ]);
            }

            return $branch;
        }

        $branch = Branch::query()->where('is_active', true)->orderBy('id')->first();

        if ($branch === null) {
            throw ValidationException::withMessages([
                'branch_id' => 'Belum ada cabang aktif.',
            ]);
        }

        return $branch;
    }

    private function replayIdempotent(Request $request, string $endpoint, ?string $key): ?JsonResponse
    {
        if (blank($key)) {
            return null;
        }

        $existing = IdempotencyKey::query()
            ->where('user_id', $request->user()->id)
            ->where('endpoint', $endpoint)
            ->where('idempotency_key', $key)
            ->first();

        if ($existing === null) {
            return null;
        }

        return response()->json(json_decode($existing->response_body, true), $existing->response_status);
    }

    private function rememberIdempotent(Request $request, string $endpoint, ?string $key, array $payload, int $status): void
    {
        if (blank($key)) {
            return;
        }

        try {
            IdempotencyKey::query()->firstOrCreate(
                [
                    'user_id' => $request->user()->id,
                    'endpoint' => $endpoint,
                    'idempotency_key' => $key,
                ],
                [
                    'response_status' => $status,
                    'response_body' => json_encode($payload),
                ],
            );
        } catch (\Throwable) {
            // A concurrent request already stored the response for this key.
        }
    }
}
