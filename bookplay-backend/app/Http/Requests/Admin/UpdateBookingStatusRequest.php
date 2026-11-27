<?php

namespace App\Http\Requests\Admin;

use App\Models\Booking;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateBookingStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return ['status' => ['required', 'in:pending,confirmed,completed,cancelled']];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            /** @var Booking|null $booking */
            $booking = $this->route('booking');
            $allowed = [
                'pending' => ['pending', 'confirmed', 'cancelled'],
                'confirmed' => ['confirmed', 'completed', 'cancelled'],
                'completed' => ['completed'],
                'cancelled' => ['cancelled'],
            ];
            if ($booking instanceof Booking && !in_array($this->input('status'), $allowed[$booking->status] ?? [], true)) {
                $validator->errors()->add('status', 'Invalid booking status transition.');
            }
        }];
    }
}
