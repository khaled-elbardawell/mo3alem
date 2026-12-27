<?php

namespace App\Notifications\General;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TeacherInvitation extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public readonly string $token) {}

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
        return (new MailMessage)
            ->subject('دعوة الانضمام إلى منصة معلّم')
            ->line('أنشأ مسؤول المنصة حساب معلم لك. عيّن كلمة مرورك لتبدأ باستخدامه.')
            ->action('تعيين كلمة المرور', route('teacher-invitations.edit', ['token' => $this->token, 'email' => $notifiable->email]))
            ->line('تنتهي صلاحية الرابط بعد ساعة. بعد تعيين كلمة المرور، فعّل بريدك الإلكتروني.');
    }
}
