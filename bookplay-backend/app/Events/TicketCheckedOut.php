<?php

namespace App\Events;

use App\Models\Ticket;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TicketCheckedOut implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public function __construct(public Ticket $ticket)
    {
        $this->ticket->loadMissing(['booking.user', 'booking.room', 'booking.transaction']);
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('channel.admin.tickets')];
    }

    public function broadcastAs(): string
    {
        return 'ticket.checked-out';
    }

    public function broadcastWith(): array
    {
        return [
            'ticket_code' => $this->ticket->ticket_code,
            'booking_code' => $this->ticket->booking->booking_code,
            'customer_name' => $this->ticket->booking->user?->name,
            'room_name' => $this->ticket->booking->room?->name,
            'checked_out_at' => $this->ticket->checked_out_at?->toIso8601String(),
            'action' => 'checked_out',
        ];
    }
}
