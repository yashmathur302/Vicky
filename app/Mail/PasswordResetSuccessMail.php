<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Models\SecurityAlert;
use App\Support\SecurityAlertLink;

class PasswordResetSuccessMail extends Mailable
{

    use Queueable, SerializesModels;

    public $user;
    public $reportUrl;
    public function __construct($user, ?string $reportUrl = null)
    {
        $this->user = $user;
        $this->reportUrl = $reportUrl ?? SecurityAlertLink::forEmail($user, SecurityAlert::TYPE_PASSWORD_RESET_SUCCESS);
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