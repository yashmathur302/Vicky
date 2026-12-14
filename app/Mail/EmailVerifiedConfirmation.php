<?php

namespace App\Mail;


use Illuminate\Mail\Mailables\Content;

use Illuminate\Mail\Mailable;

use Illuminate\Mail\Mailables\Envelope;

use Illuminate\Queue\SerializesModels;

use Illuminate\Bus\Queueable;



class EmailVerifiedConfirmation extends Mailable
{
    use Queueable, SerializesModels;

     public $user;

        public function __construct($user)
        {
              $this->user = $user;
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
