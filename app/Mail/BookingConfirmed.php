<?php

namespace App\Mail;

use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent to the client once a booking is confirmed (use case "Book a court",
 * step 6). With MAIL_MAILER=log the message is written to
 * storage/logs/laravel.log instead of being delivered; connecting the club's
 * mail service later changes the .env, not this class.
 */
class BookingConfirmed extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Booking $booking)
    {
        $this->booking->loadMissing(['court', 'client', 'coach.staffMember']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Votre réservation est confirmée — '.$this->booking->starts_at->translatedFormat('j F Y').' à '.$this->booking->starts_at->format('H:i'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.booking-confirmed',
            text: 'emails.booking-confirmed-text',
            with: [
                'booking'          => $this->booking,
                'freeCancellation' => BookingService::FREE_CANCELLATION_HOURS,
            ],
        );
    }
}
