<?php

namespace App\Notifications;

use Devlab\LaravelMailer\CustomMail\CustomMailChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SendDocument extends Notification // implements ShouldQueue
{
    // use Queueable;

    public string $subject;

    public string $html_content;

    public array $files;

    /**
     * Create a new notification instance.
     */
    public function __construct(string $subject, string $message, array $files = [])
    {
        $this->subject = $subject;
        $this->html_content = $message;
        $this->files = $files;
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
            ->subject($this->subject)
            ->view('mails.send-document', [
                'user' => $notifiable ?? null,
                'message' => $this->html_content,
            ]);

        foreach ($this->files as $file) {
            $message->attach($file);
        }

        return $message;
    }
}
