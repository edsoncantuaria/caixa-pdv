<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordPt extends ResetPassword
{
    protected function buildMailMessage($url): MailMessage
    {
        $minutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject('Redefinir sua senha · Point Of Sale')
            ->greeting('Olá!')
            ->line('Recebemos um pedido para redefinir a senha da sua conta no Point Of Sale.')
            ->action('Criar nova senha', $url)
            ->line("O link vale por {$minutes} minutos e só pode ser usado uma vez.")
            ->line('Se não foi você, ignore este e-mail: sua senha continua a mesma.')
            ->salutation('Point Of Sale');
    }
}
