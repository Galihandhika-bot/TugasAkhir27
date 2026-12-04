<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Http\Requests\Admin\UpdateBookingPaymentRequest;
use App\Http\Requests\Admin\UpdateBookingStatusRequest;
use App\Services\BookingActions;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(
        private readonly BranchContext $branch,
        private readonly BookingActions $actions,
    ) {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Booking::class);
        $bookings = $this->branch->scope(Booking::with(['user', 'room', 'bundle', 'transaction', 'branch']))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = (string) $request->string('search');
                $query->where(function ($query) use ($search): void {
                    $query->where('booking_code', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($user) => $user->where('email', 'like', "%{$search}%"));
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('booking_date'), fn ($query) => $query->whereDate('booking_date', $request->string('booking_date')))
            ->when($request->filled('payment_status'), fn ($query) => $query->whereHas('transaction', fn ($transaction) => $transaction->where('payment_status', $request->string('payment_status'))))
            ->when($request->filled('payment_method'), fn ($query) => $query->whereHas('transaction', fn ($transaction) => $transaction->where('payment_method', $request->string('payment_method'))))
            ->latest()->paginate(20)->withQueryString();
        return view('admin.bookings.index', compact('bookings'));
    }

    public function show(Booking $booking): View
    {
        Gate::authorize('view', $booking);
        return view('admin.bookings.show', ['booking' => $booking->load(['user', 'room', 'bundle', 'items.fnbItem', 'transaction', 'ticket', 'scanOverrideBy'])]);
    }

    public function updateStatus(UpdateBookingStatusRequest $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('update', $booking);
        $this->actions->updateStatus($booking, (string) $request->validated('status'));

        return back()->with('success', 'Booking status updated.');
    }

    public function updatePayment(UpdateBookingPaymentRequest $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('update', $booking);
        $this->actions->updatePayment($booking, $request->validated());

        return back()->with('success', 'Payment updated.');
    }

    public function cancel(Booking $booking): RedirectResponse
    {
        Gate::authorize('update', $booking);

        if (! $this->actions->canCancel($booking)) {
            return back()->withErrors(['booking' => 'This booking cannot be cancelled.']);
        }

        $this->actions->cancel($booking);

        return back()->with('success', 'Booking cancelled.');
    }

    public function resendReceipt(Booking $booking): RedirectResponse
    {
        Gate::authorize('update', $booking);

        try {
            $this->actions->resendReceipt($booking);
        } catch (\Throwable $e) {
            Log::error('Failed to resend booking receipt from admin.', [
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
            ]);

            return back()->withErrors(['receipt' => 'Gagal mengirim invoice: '.$e->getMessage()]);
        }

        return back()->with('success', 'Invoice dikirim ulang ke email customer.');
    }
}
