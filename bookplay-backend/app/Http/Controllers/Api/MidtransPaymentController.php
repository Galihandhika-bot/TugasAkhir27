<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Transaction;
use App\Services\InvoiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction as MidtransStatus;

class MidtransPaymentController extends Controller
{
    /**
     * Channels verified to charge successfully on this merchant account.
     * qris/ovo/google_pay are rejected by Snap here. gopay and shopeepay are left
     * out of the default list because they make Snap inject the broken "qris"
     * entry; both remain selectable explicitly (they charge fine on their own).
     * other_qris provides the working QRIS flow.
     */
    private const PAYMENT_CHANNELS = [
        'credit_card',
        'dana',
        'other_qris',
        'bca_va',
        'bni_va',
        'bri_va',
        'permata_va',
        'cimb_va',
        'echannel',
        'other_va',
        'alfamart',
        'indomaret',
        'akulaku',
        'kredivo',
    ];

    public function __construct()
    {
        Config::$serverKey = (string) config('services.midtrans.server_key');
        Config::$isProduction = (bool) config('services.midtrans.is_production', false);
        Config::$isSanitized = (bool) config('services.midtrans.is_sanitized', true);
        Config::$is3ds = (bool) config('services.midtrans.is_3ds', true);
    }

    public function createSnap(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'booking_id' => ['required', 'integer', 'exists:bookings,id'],
            'payment_method' => ['nullable', 'string', 'in:midtrans,other_qris,gopay,shopeepay,dana,bca_va,bni_va,bri_va,permata_va,cimb_va,echannel,other_va,credit_card,akulaku,kredivo,alfamart,indomaret'],
        ]);

        $user = $request->user();
        $booking = Booking::query()->with(['room', 'transaction', 'items', 'bundle'])->findOrFail($validated['booking_id']);
        abort_unless($booking->user_id === $user->id, 404);

        $transaction = $booking->transaction;
        if (!$transaction) {
            throw ValidationException::withMessages(['booking_id' => 'Transaksi booking tidak ditemukan.']);
        }
        if ($transaction->payment_status === 'paid') {
            return response()->json(['data' => [
                'snap_token' => $transaction->snap_token,
                'redirect_url' => $transaction->midtrans_redirect_url,
                'transaction_id' => $transaction->midtrans_transaction_id,
                'order_id' => $transaction->midtrans_order_id,
                'message' => 'Pembayaran sudah lunas.',
            ]]);
        }

        $channel = $validated['payment_method'] ?? null;
        $requestedChannel = $channel && $channel !== 'midtrans' && $channel !== 'cash_at_counter';

        // Reuse a still-valid Snap token instead of creating a duplicate order,
        // unless the user explicitly picked a different payment channel.
        if (!$requestedChannel
            && $transaction->midtrans_redirect_url
            && $transaction->updated_at
            && $transaction->updated_at->gt(now()->subHours(20))) {
            return response()->json(['data' => [
                'snap_token' => $transaction->snap_token,
                'redirect_url' => $transaction->midtrans_redirect_url,
                'transaction_id' => $transaction->midtrans_transaction_id,
                'order_id' => $transaction->midtrans_order_id,
                'message' => 'Melanjutkan pembayaran yang sudah dibuat.',
            ]]);
        }

        $orderId = $transaction->midtrans_order_id ?: sprintf('BP-%d-%d-%s', $booking->id, $transaction->id, Str::upper(Str::random(6)));
        $grossAmount = (int) ($transaction->amount ?: $booking->total_amount);

        $params = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $grossAmount,
            ],
            'customer_details' => [
                'first_name' => $user->name ?: 'PlayBook User',
                'email' => $user->email,
            ],
            'item_details' => [[
                'id' => (string) $booking->id,
                'price' => $grossAmount,
                'quantity' => 1,
                'name' => 'Booking ' . ($booking->booking_code ?? $booking->id),
            ]],
            'callbacks' => [
                // Must be reachable from the phone. Callbacks for the mobile SDK are
                // handled by the app deep link on /payment/finish.
                'finish' => config('services.midtrans.finish_url') ?: url('/payment/finish'),
            ],
        ];

        // Show all available payment methods provided by Midtrans.

        try {
            $snap = Snap::createTransaction($params);
        } catch (\Throwable $e) {
            // Midtrans rejects reused order_id; retry once with a fresh suffix.
            if (str_contains($e->getMessage(), 'order_id sudah digunakan')) {
                $orderId = sprintf('BP-%d-%d-%s', $booking->id, $transaction->id, Str::upper(Str::random(8)));
                $params['transaction_details']['order_id'] = $orderId;

                try {
                    $snap = Snap::createTransaction($params);
                } catch (\Throwable $retryError) {
                    return response()->json(['message' => 'Gagal membuat transaksi Midtrans: ' . $retryError->getMessage()], 500);
                }
            } else {
                return response()->json(['message' => 'Gagal membuat transaksi Midtrans: ' . $e->getMessage()], 500);
            }
        }

        $transaction->update([
            'payment_method' => 'midtrans',
            'payment_status' => 'pending',
            'midtrans_order_id' => $orderId,
            'snap_token' => $snap->token ?? null,
            'midtrans_redirect_url' => $snap->redirect_url ?? null,
        ]);

        return response()->json(['data' => [
            'snap_token' => $snap->token,
            'redirect_url' => $snap->redirect_url ?? null,
            'transaction_id' => $transaction->midtrans_transaction_id,
            'order_id' => $orderId,
            'message' => 'Snap token berhasil dibuat.',
        ]]);
    }

    public function webhook(Request $request): JsonResponse
    {
        $payload = $request->all();
        $hasNotification = $request->isMethod('post')
            && (isset($payload['order_id']) || isset($payload['signature_key']) || isset($payload['status_code']) || isset($payload['transaction_status']));

        // Allow reachability/validation probes so dashboard can save the URL.
        if (!$hasNotification) {
            return response()->json(['status' => 'ok', 'message' => 'Midtrans webhook endpoint reachable']);
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');
        $serverKey = (string) config('services.midtrans.server_key');
        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        if (!hash_equals($expected, $signatureKey)) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $transaction = Transaction::query()->where('midtrans_order_id', $orderId)->first();
        if (!$transaction) {
            return response()->json(['message' => 'Transaction not found'], 404);
        }

        [$paymentStatus, $paidAt, $ticketStatus, $bookingStatus] = $this->mapStatus(
            (string) ($payload['transaction_status'] ?? ''),
            (string) ($payload['fraud_status'] ?? '')
        );

        DB::transaction(function () use ($transaction, $payload, $paymentStatus, $paidAt, $ticketStatus, $bookingStatus): void {
            $locked = Transaction::query()->lockForUpdate()->with('booking.ticket')->findOrFail($transaction->id);
            $locked->update([
                'payment_status' => $paymentStatus,
                'payment_method' => $payload['payment_type'] ?? ($locked->payment_method ?: 'midtrans'),
                'paid_at' => $paidAt,
                'midtrans_transaction_id' => $payload['transaction_id'] ?? $locked->midtrans_transaction_id,
                'raw_notification' => $payload,
            ]);

            if ($locked->booking) {
                $locked->booking->ticket()->updateOrCreate([], ['status' => $ticketStatus]);
                if ($bookingStatus) {
                    $locked->booking->update(['status' => $bookingStatus]);
                }
            }
        });

        if ($paymentStatus === 'paid' && $transaction->booking) {
            try {
                app(InvoiceService::class)->sendReceipt(
                    $transaction->booking->fresh(['user', 'room', 'bundle', 'items', 'transaction'])
                );
            } catch (\Throwable $e) {
                Log::error('Failed to send booking receipt after Midtrans webhook.', [
                    'transaction_id' => $transaction->id,
                    'booking_id' => $transaction->booking_id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return response()->json(['data' => ['message' => 'Notification processed']]);
    }

    public function status(Request $request, string $transactionId): JsonResponse
    {
        $transaction = Transaction::query()
            ->where(function ($q) use ($transactionId): void {
                $q->where('midtrans_order_id', $transactionId)
                  ->orWhere('midtrans_transaction_id', $transactionId);
            })
            ->whereHas('booking', fn ($q) => $q->where('user_id', $request->user()->id))
            ->first();

        if (!$transaction) {
            return response()->json(['message' => 'Transaksi tidak ditemukan.'], 404);
        }

        try {
            $remoteId = $transaction->midtrans_order_id ?: $transaction->midtrans_transaction_id ?: $transactionId;
            $remote = MidtransStatus::status($remoteId);
            [$paymentStatus, $paidAt, $ticketStatus, $bookingStatus] = $this->mapStatus(
                (string) ($remote->transaction_status ?? ''),
                (string) ($remote->fraud_status ?? '')
            );
            $transaction->update([
                'payment_status' => $paymentStatus,
                'paid_at' => $paidAt ?? $transaction->paid_at,
                'midtrans_transaction_id' => $remote->transaction_id ?? $transaction->midtrans_transaction_id,
            ]);
            if ($transaction->booking) {
                $transaction->booking->ticket()->updateOrCreate([], ['status' => $ticketStatus]);
                if ($bookingStatus) {
                    $transaction->booking->update(['status' => $bookingStatus]);
                }
            }

            if ($paymentStatus === 'paid' && $transaction->booking) {
                try {
                    app(InvoiceService::class)->sendReceipt(
                        $transaction->booking->fresh(['user', 'room', 'bundle', 'items', 'transaction'])
                    );
                } catch (\Throwable $e) {
                    Log::error('Failed to send booking receipt after status check.', [
                        'transaction_id' => $transaction->id,
                        'booking_id' => $transaction->booking_id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        } catch (\Throwable $e) {
            // Fallback to local status when Midtrans API is unreachable.
        }

        $fresh = $transaction->fresh();
        return response()->json(['data' => [
            'status' => $fresh->payment_status,
            'transaction_id' => $fresh->midtrans_transaction_id,
            'order_id' => $fresh->midtrans_order_id,
            'message' => 'Status pembayaran diperbarui.',
        ]]);
    }

    private function mapStatus(string $transactionStatus, string $fraudStatus): array
    {
        $status = strtolower($transactionStatus);
        $fraud = strtolower($fraudStatus);

        if ($status === 'capture') {
            if ($fraud === 'challenge') {
                return ['pending', null, 'unpaid', null];
            }
            return ['paid', now(), 'paid', 'confirmed'];
        }
        if ($status === 'settlement') {
            return ['paid', now(), 'paid', 'confirmed'];
        }
        if ($status === 'pending') {
            return ['pending', null, 'unpaid', null];
        }
        if ($status === 'deny' || $status === 'failure') {
            return ['failed', null, 'unpaid', null];
        }
        if ($status === 'cancel') {
            return ['failed', null, 'unpaid', 'cancelled'];
        }
        if ($status === 'expire' || $status === 'expired') {
            return ['expired', null, 'unpaid', 'cancelled'];
        }
        if ($status === 'refund' || $status === 'partial_refund') {
            return ['refunded', null, 'unpaid', 'cancelled'];
        }

        return ['pending', null, 'unpaid', null];
    }
}
