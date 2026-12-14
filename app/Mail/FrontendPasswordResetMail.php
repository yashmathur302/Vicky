<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Mail\Mailables\Content;

class FrontendPasswordResetMail extends Mailable
{
     use Queueable, SerializesModels;

    public $name;
    public $email;
    public $resetUrl;
    public $reportUrl;

    public function __construct(string $name, string $email, string $resetUrl, ?string $reportUrl = null)
    {
        
        $this->name      = $name;
        $this->email     = $email;
        $this->resetUrl  = $resetUrl;
        $this->reportUrl = $reportUrl;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
              subject: 'Password Reset Request - ' . config('app.name', 'TeachYou'),
        );
    }


    public function content(): Content
    {
            return new Content(
                  markdown: 'emails.frontend_reset_password',
            );
    }


}

