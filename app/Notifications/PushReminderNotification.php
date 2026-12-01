<?php

namespace App\Notifications;

use App\Services\OrganizationSettings;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Mail only: the Kamerad has no push device yet, so the bell would miss the point. A short guide to
 * install the app and switch push on; the button leads to the login (no login link in the mail).
 */
class PushReminderNotification extends Notification
{
    public function __construct(private readonly string $from) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $org = app(OrganizationSettings::class);

        return (new MailMessage)
            ->subject('Mitteilungen aufs Handy: Push in openwehr einschalten')
            ->greeting('Hallo '.$notifiable->name.',')
            ->line($this->from.' bittet dich, Push-Benachrichtigungen in openwehr einzuschalten. Dann bekommst du Mitteilungen, Termine und Rückfragen direkt aufs Handy – auch wenn die App geschlossen ist.')
            ->line('**Android (Chrome):** openwehr öffnen und anmelden, im Menü (⋮) „App installieren“ wählen, die App öffnen und unter Profil → Push-Benachrichtigungen den Schalter antippen.')
            ->line('**iPhone (Safari, ab iOS 16.4):** openwehr öffnen und anmelden, auf „Teilen“ → „Zum Home-Bildschirm“ tippen, die App vom Home-Bildschirm öffnen (Anmeldung mit dem Code aus der Mail) und unter Profil → Push-Benachrichtigungen den Schalter antippen.')
            ->action('openwehr öffnen', route('auth.magic-link.form'))
            ->line('Du bekommst nur Titel und erste Zeile aufs Handy; ausschalten kannst du Push jederzeit im Profil.')
            ->salutation($org->salutation());
    }
}
