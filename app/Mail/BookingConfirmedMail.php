<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class BookingConfirmedMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public array $payload,
        public string $subjectLine,
        public string $qrBytes = '',
        public string $logoBytes = ''
    ) {}

    public function build()
    {
        $mail = $this->subject($this->subjectLine)
            ->view('emails.booking_confirmation', array_merge($this->payload, [
                'qrBytes' => $this->qrBytes,
                'logoBytes' => $this->logoBytes,
            ]));

        if ($this->qrBytes !== '') {
            $mail->attachData($this->qrBytes, 'CheckIn_QR.png', [
                'mime' => 'image/png',
            ]);
        }

        return $mail;
    }
}
