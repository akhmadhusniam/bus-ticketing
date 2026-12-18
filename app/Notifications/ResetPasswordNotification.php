<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends ResetPassword
{
    protected function buildMailMessage($url)
    {
        return (new MailMessage)
            ->subject('Atur ulang kata sandi')
            ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akun Anda.')
            ->action('Atur ulang kata sandi', $url)
            ->line('Tautan ini berlaku '.config('auth.passwords.users.expire').' menit.')
            ->line('Abaikan email ini bila Anda tidak memintanya.');
    }
}
