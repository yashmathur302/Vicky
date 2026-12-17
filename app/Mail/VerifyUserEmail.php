<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Support\SecurityAlertLink;
use App\Models\SecurityAlert;

class VerifyUserEmail extends Mailable
{
 use Queueable, SerializesModels;

 public $user;
 public $verificationUrl;
 public $reportUrl;

     public function __construct($user, $verificationUrl, ?string $reportUrl = null)
    {
        $this->user = $user;
        $this->verificationUrl = $verificationUrl;
        $this->reportUrl = $reportUrl ?? SecurityAlertLink::forEmail($user, SecurityAlert::TYPE_EMAIL_VERIFICATION);
    }

 public function envelope(): Envelope
 { 
      return new Envelope(
          subject: 'Verify Your Email Address',
      );
 }

 public function content(): Content
 {
      return new Content(
              markdown: 'emails.verify_email',
     );
 }
}