<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPassword extends Notification
{
    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()]);

        return (new MailMessage)
            ->subject('Nieuw wachtwoord instellen')
            ->line('Je ontvangt deze mail omdat er een nieuw wachtwoord is aangevraagd voor je account.')
            ->action('Stel een nieuw wachtwoord in', $url)
            ->line('Deze link is 60 minuten geldig. Heb je niets aangevraagd? Dan hoef je niets te doen.');
    }
}
