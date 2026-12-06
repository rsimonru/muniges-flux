<?php

namespace App\Notifications;

use App\Models\SportsEventsRegistration;
use Devlab\LaravelMailer\CustomMail\CustomMailChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SendSportsEventsRegistration extends Notification implements ShouldQueue
{
    use Queueable;

    public SportsEventsRegistration $registration;

    public array $files;

    /**
     * Create a new notification instance.
     */
    public function __construct(SportsEventsRegistration $registration, array $files = [])
    {
        $this->registration = $registration;
        // Base64-encode raw binary attachments so the queued job payload stays valid UTF-8/JSON.
        $this->files = array_map(fn (string $file) => base64_encode($file), $files);
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return [CustomMailChannel::class];
    }

    public function toCustomMail(object $notifiable)
    {
        $message = (new MailMessage)
            ->from(config('mail.from.address'), config('mail.from.name'))
            ->subject(__('sports.registration_mail_subject'))
            ->view('mails.send_sports_events_registration', [
                'townhall' => $this->registration->sports_event->townhall,
                'user' => $notifiable ?? null,
                'html_content' => __('sports.registration_mail_body'),
            ]);

        foreach ($this->files as $file) {
            $message->attachData(base64_decode($file), 'Inscripcion.pdf');
        }

        return $message;
    }
}
