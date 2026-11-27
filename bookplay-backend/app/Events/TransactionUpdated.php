<?php

namespace App\Events;

use App\Models\Transaction;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TransactionUpdated implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public function __construct(public Transaction $transaction)
    {
        $this->transaction->loadMissing(['booking.user', 'booking.room']);
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('channel.admin.transactions')];
    }

    public function broadcastAs(): string
    {
        return 'transaction.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'transaction' => $this->transaction->toArray(),
            'booking_code' => $this->transaction->booking->booking_code,
            'customer_name' => $this->transaction->booking->user?->name,
            'room_name' => $this->transaction->booking->room?->name,
            'amount' => $this->transaction->amount,
            'payment_status' => $this->transaction->payment_status,
        ];
    }
}
