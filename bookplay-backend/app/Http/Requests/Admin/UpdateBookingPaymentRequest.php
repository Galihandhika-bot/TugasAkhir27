<?php

namespace App\Http\Requests\Admin;

use App\Models\Booking;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateBookingPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'payment_status' => ['required', 'in:pending,paid,failed,refunded,expired'],
            'payment_method' => ['required', 'string', 'max:50'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            /** @var Booking|null $booking */
            $booking = $this->route('booking');
            $current = $booking?->transaction?->payment_status ?? 'pending';
            $allowed = [
                'pending' => ['pending', 'paid', 'failed', 'expired'],
                'failed' => ['failed', 'pending', 'paid', 'expired'],
                'expired' => ['expired', 'pending', 'paid'],
                'paid' => ['paid', 'refunded'],
                'refunded' => ['refunded'],
            ];
            if ($booking instanceof Booking && !in_array($this->input('payment_status'), $allowed[$current] ?? [], true)) {
                $validator->errors()->add('payment_status', 'Invalid payment status transition.');
            }
        }];
    }
}
