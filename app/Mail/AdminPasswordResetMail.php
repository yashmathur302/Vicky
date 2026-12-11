<?php

namespace App\Mail;


use Illuminate\Mail\Mailable;

use Illuminate\Bus\Queueable;

use Illuminate\Queue\SerializesModels;

use Illuminate\Mail\Mailables\Envelope;

use Illuminate\Mail\Mailables\Content;

class AdminPasswordResetMail extends Mailable
{
     use Queueable, SerializesModels;

      public $token;
      public $email;
      public $name;

     public function __construct($token, $email, $name)
     {
         $this->token = $token;
         $this->email = $email;
         $this->name = $name;
     }

        public function envelope(): Envelope
        {
            return new Envelope(
                    subject: 'Reset Your Admin Password',
            );
        }

        public function content(): Content
        {
            return new Content(
                    markdown: 'emails.email_template',
            );
        }
}