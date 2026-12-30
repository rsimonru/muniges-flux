<?php

namespace App\Notifications;

use App\Models\SportsInstallationsReservation;
use App\Models\TownHall;
use Devlab\LaravelMailer\CustomMail\CustomMailChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SendSportsIntallationsReservationsPayment extends Notification implements ShouldQueue
{
    use Queueable;

    public SportsInstallationsReservation $reservation;

    public array $files;

    public TownHall $townhall;

    /**
     * Create a new notification instance.
     */
    public function __construct(SportsInstallationsReservation $reservation, TownHall $townhall, array $files = [])
    {
        $this->reservation = $reservation;
        $this->townhall = $townhall;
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
            ->subject(__('sports.reservation_payment_mail_subject'))
            ->view('mails.send_sports_installations_reservations_payment', [
                'townhall' => $this->townhall,
                'user' => $notifiable ?? null,
                'html_content' => __('sports.reservation_payment_mail_body'),
            ]);

        foreach ($this->files as $file) {
            $message->attachData(base64_decode($file), 'Reserva.pdf');
        }

        return $message;
    }
}
