<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VerifyTenantEmailNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly string $verificationUrl) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Verifica tu cuenta de asociación')
            ->line('Confirma tu correo electrónico para activar el acceso a tu asociación.')
            ->action('Verificar correo', $this->verificationUrl)
            ->line('Este enlace expira en 24 horas.');
    }
}
