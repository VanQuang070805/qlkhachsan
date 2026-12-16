<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class BookingRefundedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Booking $booking,
        public string $reference
    ) {}

    public function build()
    {
        $hotel = config('app.name', 'Rosaliza Hotel');

        return $this->subject("Xác nhận hoàn tiền đơn #{$this->booking->id} - {$hotel}")
            ->view('emails.booking_refunded');
    }
}
