<?php

namespace App\Mail;

use App\Models\Booking;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class BookingReceiptMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Booking $booking,
    ) {
    }

    public function build(): self
    {
        $this->booking->loadMissing(['user', 'room', 'bundle', 'items', 'transaction']);

        $pdf = Pdf::loadView('pdf.booking-receipt', [
            'booking' => $this->booking,
            'transaction' => $this->booking->transaction,
        ])->setPaper('a4');

        return $this->subject('Invoice Booking '.$this->booking->booking_code)
            ->view('emails.booking-receipt', ['booking' => $this->booking])
            ->attachData(
                $pdf->output(),
                'Invoice-'.$this->booking->booking_code.'.pdf',
                ['mime' => 'application/pdf']
            );
    }
}