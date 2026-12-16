<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class BookingCancelledMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Booking $booking
    ) {}

    public function build()
    {
        $hotel = config('app.name', 'Rosaliza Hotel');

        return $this->subject("Xác nhận hủy đặt phòng #{$this->booking->id} - {$hotel}")
            ->view('emails.booking_cancelled');
    }
}
