<?php

namespace App\Mail;


use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Models\SecurityAlert;
use App\Support\SecurityAlertLink;



class EmailVerifiedConfirmation extends Mailable
{
    use Queueable, SerializesModels;

     public $user;
     public $reportUrl;

        public function __construct($user, ?string $reportUrl = null)
        {
            $this->user = $user;
            $this->reportUrl = $reportUrl ?? SecurityAlertLink::forEmail($user, SecurityAlert::TYPE_EMAIL_VERIFIED);
        }

        public function envelope(): Envelope
        {
            return new Envelope(
              subject: 'Email Verified Successfully',
            );
        }


        public function content(): Content
        {
         return new Content(
            markdown: 'emails.verification_success',
         );
        }


}
