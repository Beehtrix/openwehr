<?php

namespace Modules\Mitteilungen\src\Notifications;

use App\Services\OrganizationSettings;
use App\Support\Markdown;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Mitteilungen\src\Models\Announcement;

/**
 * A Mitteilung for "Eltern der Abteilung" to an Erziehungsberechtigte(r), by mail only (parents have no bell or
 * push). The Eltern-Bereich shows it with its attachments.
 */
class ParentAnnouncementNotification extends Notification
{
    public function __construct(private readonly Announcement $announcement) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject(($this->announcement->important ? 'Wichtig: ' : 'Mitteilung: ').$this->announcement->title)
            ->greeting('Hallo '.$notifiable->name.',')
            ->line('diese Mitteilung ist für die Eltern ('.$this->announcement->parentGroups()->pluck('name')->implode(', ').').')
            ->line('**'.$this->announcement->title.'**');

        if (filled($this->announcement->body)) {
            $mail->line(Markdown::html($this->announcement->body));
        }
        if ($this->announcement->files()->exists()) {
            $mail->line('Anhänge: '.$this->announcement->files()->pluck('filename')->implode(', ').' – im Eltern-Bereich.');
        }

        return $mail->action('Zum Eltern-Bereich', route('parents.index'))
            ->line('Anmeldung mit dieser E-Mail-Adresse.')
            ->salutation(app(OrganizationSettings::class)->salutation());
    }
}
