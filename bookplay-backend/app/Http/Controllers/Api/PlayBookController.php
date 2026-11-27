<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Events\BookingCreated;
use App\Events\BookingUpdated;
use App\Http\Requests\Api\RescheduleBookingRequest;
use App\Models\Booking;
use App\Models\BookingReschedule;
use App\Models\Bundle;
use App\Models\FnbCategory;
use App\Models\IdempotencyKey;
use App\Models\OperatingHour;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Models\RoomFacility;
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
    public function rooms(): JsonResponse
    {
        return response()->json(['data' => Room::query()
            ->with('category')
            ->where('status', 'Available')
            ->where('is_closed', false)
            ->where('quantity', '>', 0)
            ->orderByRaw("CASE type WHEN 'REGULAR' THEN 1 WHEN 'DELUXE' THEN 2 WHEN 'VVIP' THEN 3 ELSE 4 END")
            ->paginate(50)]);
    }

    public function availableRooms(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'booking_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'duration_hours' => ['required', 'integer', 'min:1', 'max:24'],
        ]);

        $date = Carbon::createFromFormat('Y-m-d', $validated['booking_date']);
        $operatingHour = OperatingHour::query()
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

        $runningCounts = Ticket::query()
            ->join('bookings', 'bookings.id', '=', 'tickets.booking_id')
            ->whereNotNull('tickets.checked_in_at')
            ->whereNull('tickets.checked_out_at')
            ->whereNotIn('bookings.status', ['cancelled', 'completed'])
            ->selectRaw('bookings.room_id as room_id, COUNT(*) as total')
            ->groupBy('bookings.room_id')
            ->pluck('total', 'room_id');

        $rooms = Room::query()
            ->with('category')
            ->where('status', 'Available')
            ->where('is_closed', false)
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
            'data' => $rooms,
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

    public function categories(): JsonResponse
    {
        return response()->json(['data' => FnbCategory::query()->where('is_active', true)->with([
            'items' => fn ($query) => $query->where('is_available', true)->where('quantity', '>', 0),
        ])->get()]);
    }

    public function bundles(): JsonResponse
    {
        return response()->json(['data' => Bundle::query()->with('category')->where('is_active', true)->get()]);
    }

    public function operatingHours(): JsonResponse
    {
        return response()->json(['data' => OperatingHour::query()->orderBy('day_of_week')->get()]);
    }

    public function profile(Request $request): JsonResponse
    {
        $validated = $request->validate(['name' => ['sometimes', 'required', 'string', 'max:255']]);
        $user = $request->user();
        if (array_key_exists('name', $validated)) {
            $user->update(['name' => $validated['name']]);
        }

        return response()->json(['data' => $user->fresh()->only(['id', 'name', 'email', 'role', 'status'])]);
    }

    public function bookings(Request $request): JsonResponse
    {
        $bookings = $request->user()->bookings()
            ->with(['room', 'bundle', 'items', 'transaction', 'ticket'])
            ->latest()
            ->paginate(20);

        return response()->json(['data' => $bookings]);
    }

    public function transactions(Request $request): JsonResponse
    {
        $transactions = Transaction::query()
            ->whereHas('booking', fn ($query) => $query->where('user_id', $request->user()->id))
            ->with(['booking.room', 'booking.ticket'])
            ->latest()
            ->paginate(20);

        return response()->json(['data' => $transactions]);
    }

    public function tickets(Request $request): JsonResponse
    {
        $tickets = Ticket::query()
            ->whereHas('booking', fn ($query) => $query->where('user_id', $request->user()->id))
            ->with(['booking.room', 'booking.transaction'])
            ->latest()
            ->paginate(20);

        return response()->json(['data' => $tickets]);
    }

    public function showTicket(Request $request, Ticket $ticket): JsonResponse
    {
        abort_unless($ticket->booking()->where('user_id', $request->user()->id)->exists(), 404);

        return response()->json(['data' => $ticket->load(['booking.room', 'booking.bundle', 'booking.items', 'booking.transaction'])]);
    }

    public function bookingTransaction(Request $request, Booking $booking): JsonResponse
    {
        abort_unless($booking->user_id === $request->user()->id, 404);

        $transaction = $booking->transaction()->with(['booking.room', 'booking.ticket'])->firstOrFail();

        return response()->json(['data' => $transaction]);
    }

    public function bookingTicket(Request $request, Booking $booking): JsonResponse
    {
        abort_unless($booking->user_id === $request->user()->id, 404);

        $ticket = $booking->ticket()->with(['booking.room', 'booking.bundle', 'booking.items', 'booking.transaction'])->firstOrFail();

        return response()->json(['data' => $ticket]);
    }

    public function storeBooking(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'booking_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'duration_hours' => ['required', 'integer', 'min:1', 'max:24'],
            'payment_method' => ['required', 'string', 'max:50'],
            'bundle_id' => ['nullable', 'integer', 'exists:bundles,id'],
            'items' => ['array'],
            'items.*.fnb_item_id' => ['required', 'integer', 'exists:fnb_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $start = Carbon::createFromFormat('H:i', $validated['start_time']);
        $end = Carbon::createFromFormat('H:i', $validated['end_time']);
        if ($end->lessThanOrEqualTo($start)) {
            throw ValidationException::withMessages([
                'end_time' => 'Bookings cannot cross midnight; end time must be after start time.',
            ]);
        }
        $durationMinutes = $start->diffInMinutes($end);
        if ($durationMinutes % 60 !== 0 || intdiv($durationMinutes, 60) !== $validated['duration_hours']) {
            throw ValidationException::withMessages([
                'duration_hours' => 'Duration must match the selected start and end times.',
            ]);
        }
        $bookingDate = Carbon::createFromFormat('Y-m-d', $validated['booking_date']);
        if ($bookingDate->isPast() && !$bookingDate->isToday()) {
            throw ValidationException::withMessages(['booking_date' => 'The booking date cannot be in the past.']);
        }
        if ($bookingDate->isToday() && $start->isPast()) {
            throw ValidationException::withMessages(['start_time' => 'The selected start time has already passed.']);
        }
        $maxDate = Carbon::today()->addDays(7);
        if ($bookingDate->gt($maxDate)) {
            throw ValidationException::withMessages(['booking_date' => 'Booking hanya dapat dibuat maksimal 1 minggu ke depan.']);
        }

        $idempotencyKey = $request->header('Idempotency-Key');
        if ($replayed = $this->replayIdempotent($request, 'bookings.store', $idempotencyKey)) {
            return $replayed;
        }

        $booking = DB::transaction(function () use ($validated, $request): Booking {
            $room = Room::query()->lockForUpdate()->findOrFail($validated['room_id']);
            if ($room->is_closed || $room->status !== 'Available') {
                throw ValidationException::withMessages(['room_id' => 'Room is not available.']);
            }
            $operatingHour = OperatingHour::query()
                ->where('day_of_week', Carbon::createFromFormat('Y-m-d', $validated['booking_date'])->dayOfWeek)
                ->first();
            if ($operatingHour === null || !$operatingHour->is_open) {
                throw ValidationException::withMessages(['booking_date' => 'The venue is closed on the selected date.']);
            }
            $openTime = substr((string) $operatingHour->open_time, 0, 5);
            $closeTime = substr((string) $operatingHour->close_time, 0, 5);
            if ($validated['start_time'] < $openTime || $validated['end_time'] > $closeTime) {
                throw ValidationException::withMessages(['booking_date' => 'The selected time is outside operating hours.']);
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
                throw ValidationException::withMessages(['room_id' => 'Room stock is empty.']);
            }
            if (($activeBookings + $runningCount) >= $room->quantity) {
                throw ValidationException::withMessages(['room_id' => 'All room units are already booked or currently running.']);
            }

            $bundle = !empty($validated['bundle_id']) ? Bundle::findOrFail($validated['bundle_id']) : null;
            if ($bundle && (!$bundle->is_active || $bundle->room_type !== $room->type)) {
                throw ValidationException::withMessages(['bundle_id' => 'The selected bundle is not available for this room.']);
            }
            $items = collect($validated['items'] ?? [])->map(function (array $item) {
                $fnbItem = \App\Models\FnbItem::query()
                    ->where('is_available', true)
                    ->lockForUpdate()
                    ->findOrFail($item['fnb_item_id']);
                if ($fnbItem->quantity < $item['quantity']) {
                    throw ValidationException::withMessages([
                        "items.{$fnbItem->id}" => "Stock for {$fnbItem->name} is not enough ({$fnbItem->quantity} left).",
                    ]);
                }

                return $fnbItem->setAttribute('requested_quantity', $item['quantity']);
            });
            $fnbSubtotal = $items->sum(fn ($item) => $item->price * $item->requested_quantity);
            $roomTotal = $room->price_per_hour * $validated['duration_hours'];
            $bundlePrice = $bundle?->price ?? 0;
            $booking = $request->user()->bookings()->create([
                'booking_code' => 'BK-'.strtoupper(Str::random(10)),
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

        $booking->load(['room', 'bundle', 'items', 'transaction', 'ticket']);
        // Broadcasting is best-effort: a broken realtime server must never fail the booking.
        try {
            broadcast(new BookingCreated($booking))->toOthers();
        } catch (\Throwable $e) {
            \Log::warning('Booking broadcast skipped: '.$e->getMessage());
        }

        $payload = ['data' => $booking];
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
                throw ValidationException::withMessages(['booking' => 'This booking cannot be cancelled.']);
            }
            $locked->update(['status' => 'cancelled']);

            foreach ($locked->items as $item) {
                \App\Models\FnbItem::query()->whereKey($item->fnb_item_id)->increment('quantity', $item->quantity);
            }
        });

        $payload = ['data' => $booking->fresh()->load(['room', 'bundle', 'items', 'transaction', 'ticket'])];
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
                throw ValidationException::withMessages(['booking' => 'This booking cannot be rescheduled.']);
            }
            if ($locked->transaction?->payment_status === 'refunded') {
                throw ValidationException::withMessages(['booking' => 'This booking cannot be rescheduled because the payment has been refunded.']);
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
                throw ValidationException::withMessages(['booking_date' => 'The new booking time cannot be in the past.']);
            }

            $endAt = $startAt->copy()->addHours($locked->duration_hours);
            if ($endAt->toDateString() !== $startAt->toDateString()) {
                throw ValidationException::withMessages(['start_time' => 'Bookings cannot cross midnight.']);
            }
            $endTime = $endAt->format('H:i');

            $operatingHour = OperatingHour::query()
                ->where('day_of_week', $startAt->dayOfWeek)
                ->first();
            if ($operatingHour === null || !$operatingHour->is_open) {
                throw ValidationException::withMessages(['booking_date' => 'The venue is closed on the selected date.']);
            }
            $openTime = substr((string) $operatingHour->open_time, 0, 5);
            $closeTime = substr((string) $operatingHour->close_time, 0, 5);
            if ($validated['start_time'] < $openTime || $endTime > $closeTime) {
                throw ValidationException::withMessages(['booking_date' => 'The selected time is outside operating hours.']);
            }

            $room = Room::query()->lockForUpdate()->findOrFail($locked->room_id);
            if ($room->is_closed || $room->status !== 'Available') {
                throw ValidationException::withMessages(['room_id' => 'Room is not available.']);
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
                throw ValidationException::withMessages(['room_id' => 'All room units are already booked for the selected time.']);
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
        $payload = ['data' => $booking];
        $this->rememberIdempotent($request, 'bookings.reschedule', $idempotencyKey, $payload, 200);

        try {
            broadcast(new BookingUpdated($booking))->toOthers();
        } catch (\Throwable $e) {
            \Log::warning('Booking reschedule broadcast skipped: '.$e->getMessage());
        }

        return response()->json($payload);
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
