<?php

namespace App\Mail;


use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Models\SecurityAlert;
use App\Support\SecurityAlertLink;


class UserBannedMail extends Mailable
{
 use Queueable, SerializesModels;

 public $user;

 public $reportUrl;

 public function __construct(User $user, ?string $reportUrl = null)
 {
     $this->user = $user;
    $this->reportUrl = $reportUrl ?? SecurityAlertLink::forEmail($user, SecurityAlert::TYPE_ACCOUNT_BANNED);
 }

 public function envelope(): Envelope
 {
     return new Envelope(
         subject: 'Account Suspension Notice - ' . config('app.name'),
     );
 }

 public function content(): Content
 {
     return new Content(
         markdown: 'emails.user_banned',
     );
 }
}