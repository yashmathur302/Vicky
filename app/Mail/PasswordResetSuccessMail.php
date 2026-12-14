<?php

namespace App\Mail;

use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailable;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Mail\Mailables\Content;

class PasswordResetSuccessMail extends Mailable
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
               subject: 'Security Alert: Password Changed Successfully - ' . config('app.name', 'TeachYou'),
        );
    }

    public function content(): Content  
    {
        return new Content(
         markdown: 'emails.password_reset_success',
        );
    }


}