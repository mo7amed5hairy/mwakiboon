<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PatientAppointmentNotifications extends Notification
{
    use Queueable;

    protected $appointments;

    /**
     * Create a new notification instance.
     *
     * @param array $appointments
     */
    public function __construct(array $appointments)
    {
        $this->appointments = $appointments;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return ['database']; // فقط تخزين في جدول notifications
    }

    /**
     * Get the array representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toDatabase($notifiable)
    {
        return [
            'message' => 'لديك مواعيد قادمة',
            'appointments' => $this->appointments,
        ];
    }
}
