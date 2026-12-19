<?php
namespace App\Mail;
use App\Models\Booking;
use App\Models\SiteSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
class BookingActivatedNotification extends Mailable {
 use Queueable, SerializesModels;
 public function __construct(public Booking $booking) {}
 public function envelope(): Envelope { return new Envelope(from: new Address(SiteSetting::get('mail_from_address','info@easyticket.com.pk'),SiteSetting::get('mail_from_name','EasyTicket Pakistan')),subject:'Your EasyTicket booking is confirmed - '.$this->booking->booking_code); }
 public function content(): Content { return new Content(view:'emails.booking-activated',with:['booking'=>$this->booking]); }
 public function attachments(): array { return []; }
}