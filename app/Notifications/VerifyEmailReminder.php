<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\HtmlString;
use App\Models\User;
use App\Models\SecurityAlert;
use App\Support\SecurityAlertLink;

class VerifyEmailReminder extends VerifyEmail
{
    public ?string $reportUrl;

    public function __construct(?string $reportUrl = null)
    {
      $this->reportUrl = $reportUrl;
    }

    public function toMail($notifiable)
    {
        $verificationUrl = $this->verificationUrl($notifiable);

        if (static::$toMailCallback) {
            return call_user_func(static::$toMailCallback, $notifiable, $verificationUrl);
        }

        $reportUrl = $this->reportUrl;

        if (empty($reportUrl) && $notifiable instanceof User) {
            $reportUrl = SecurityAlertLink::forEmail($notifiable, SecurityAlert::TYPE_VERIFICATION_REMINDER);
        }

        return $this->buildMailMessage($verificationUrl, $reportUrl);
    }

    protected function buildMailMessage($url, ?string $reportUrl = null)
    {
         $timeLimit = config('verification.ban_after_minutes') - config('verification.reminder_after_minutes');
        $appName   = e(config('app.name'));
        $reportUrl = $reportUrl ?? $this->reportUrl;

        $mail = (new MailMessage)
            ->subject('Action required: verify your email')
            ->greeting('Hi there!')
            ->line("You signed up recently but haven't verified your email address yet.")
            ->line("If your email is not verified within {$timeLimit} minutes, your account will be suspended. Please verify your email address to avoid this.");
            // ->action('Verify Email Address', $url);


        if (! empty($reportUrl)) {
            $buttonHtml = new HtmlString(
                '<div style="text-align: center; margin: 22px 0;">' .
                    '<a href="' . e($reportUrl) . '" ' .
                       'style="background-color: #e3342f; border-radius: 4px; color: #ffffff; display: inline-block; font-size: 15px; font-weight: bold; line-height: 1.4; padding: 10px 22px; text-decoration: none; -webkit-text-size-adjust: none;">' .
                        'Report Unauthorized Registration' .
                    '</a>' .
                '</div>'
            );

            $mail->line(new HtmlString('<hr style="border: none; border-top: 1px solid #e8e5ef; margin: 24px 0;">'))
                ->line(new HtmlString("<strong>Didn't create this account?</strong>"))
                ->line("If you did not register on {$appName}, someone may have used your email address without permission. You can report this unauthorized activity:")
                ->line($buttonHtml);
        }

        return $mail;

    }
}