<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TwoFactorCodeNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $code;
    protected $expiresAt;

    /**
     * Create a new notification instance.
     */
    public function __construct(string $code, $expiresAt)
    {
        $this->code = $code;
        $this->expiresAt = $expiresAt;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $expiresIn = $this->expiresAt->diffForHumans();
        
        return (new MailMessage)
            ->subject('Two-Factor Authentication Code')
            ->greeting('Hello ' . $notifiable->name)
            ->line('You have requested a two-factor authentication code.')
            ->line('Your verification code is:')
            ->line('**' . $this->code . '**')
            ->line('This code expires in ' . $expiresIn . '.')
            ->line('If you did not request this code, you can ignore this message.')
            ->salutation('Regards, ' . config('app.name'));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'code' => $this->code,
            'expires_at' => $this->expiresAt,
            'type' => 'two_factor_code',
        ];
    }
}
