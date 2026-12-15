<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Lang;
use SensitiveParameter;

final class UserInvitationNotification extends Notification {
    // Not ShouldQueue: the URL holds a live token that a queued job would persist in the jobs table.

    public function __construct(
        #[SensitiveParameter] public readonly string $url,
        public readonly int $validity_hours,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage {
        return (new MailMessage)
            ->subject(Lang::string('Set your password'))
            ->line(Lang::string('An account was created for you. Open the link below to verify your email address and set your password.'))
            ->action(Lang::string('Set your password'), $this->url)
            ->line(Lang::string('This link works only once and expires in :hours hours.', ['hours' => $this->validity_hours]))
            ->line(Lang::string('If you did not expect this email, you can ignore it.'));
    }
}
