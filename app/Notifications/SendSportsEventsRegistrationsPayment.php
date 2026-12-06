<?php

namespace App\Notifications;

use App\Models\SportsEventsRegistrationsPayment;
use Devlab\LaravelMailer\CustomMail\CustomMailChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SendSportsEventsRegistrationsPayment extends Notification implements ShouldQueue
{
    use Queueable;

    public SportsEventsRegistrationsPayment $payment;

    public array $files;

    /**
     * Create a new notification instance.
     */
    public function __construct(SportsEventsRegistrationsPayment $payment, array $files = [])
    {
        $this->payment = $payment;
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
            ->subject(__('sports.registration_payment_mail_subject'))
            ->view('mails.send_sports_events_registrations_payment', [
                'townhall' => $this->payment->sports_events_registration->sports_event->townhall,
                'user' => $notifiable ?? null,
                'html_content' => __('sports.registration_payment_mail_body'),
            ]);

        foreach ($this->files as $file) {
            $message->attachData(base64_decode($file), 'Payment.pdf');
        }

        return $message;
    }
}
