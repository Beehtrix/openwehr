<?php

namespace Modules\Kalender\src\Notifications;

use App\Models\Guardian;
use App\Services\OrganizationSettings;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;
use Modules\Kalender\src\Models\Event;

/**
 * A Kalender mail (new, changed, cancelled, reminder) to a parent when the Termin is for "Eltern der Abteilung",
 * e.g. an Elternabend. The parent answers for themselves – not for the child – on a signed page without login;
 * the Eltern-Bereich (Eltern-Login with the same address) has it too.
 */
class ParentEventNotification extends Notification
{
    public function __construct(private readonly Notification $original, private readonly Event $event) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $original = method_exists($this->original, 'toMail') ? $this->original->toMail($notifiable) : new MailMessage;
        $mail = (new MailMessage)
            ->subject($original->subject)
            ->greeting('Hallo '.$notifiable->name.',')
            ->line('dieser Termin ist für die Eltern ('.$this->event->parentGroups()->pluck('name')->implode(', ').').');
        foreach ([...$original->introLines, ...$original->outroLines] as $line) {
            $mail->line($line);
        }

        if ($this->event->rsvp && $this->event->acceptsResponses() && $notifiable instanceof Guardian) {
            $mail->action('Rückmeldung geben', self::url($this->event, $notifiable));
        }

        $mail->line('Alle Termine, das Kalender-Abo für dein Handy und mehr findest du im Eltern-Bereich: '.route('parents.index').' – Anmeldung mit dieser E-Mail-Adresse.');

        return $mail->salutation(app(OrganizationSettings::class)->salutation());
    }

    /** Valid until the event begins */
    public static function url(Event $event, Guardian $guardian): string
    {
        return URL::temporarySignedRoute('kalender.parent-response', $event->starts_at->copy()->max(now()->addHour()), ['event' => $event->id, 'guardian' => $guardian->id]);
    }
}
